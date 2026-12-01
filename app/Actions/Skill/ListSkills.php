<?php

namespace App\Actions\Skill;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Skill\Data\AgentSkillsData;
use App\Actions\Skill\Data\ProjectSkillNamesData;
use App\Actions\Skill\Data\SkillData;
use App\Actions\Skill\Helpers\SkillPlace;
use App\Enums\SkillLevel;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Skill;
use App\Models\User;
use App\Policies\SkillPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ListSkills
{
    public function __construct(
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * The skills in `place`, by name, for a viewer the caller knows can see it.
     *
     * @return Collection<int, SkillData>
     */
    public function in(SkillPlace $place, User $viewer): Collection
    {
        $canEditAgent = $place->level() === SkillLevel::Agent && Gate::forUser($viewer)->allows('update', $place->agent);

        return $place->skills()
            ->with('creator')
            ->orderBy('name')
            ->get()
            ->map(fn (Skill $skill): SkillData => SkillData::fromModel(
                $skill->setRelation('container', $place->project)->setRelation('agent', $place->agent),
                $place->level() === SkillLevel::Agent ? $canEditAgent : SkillPolicy::isMakerOrAdmin($viewer, $skill),
            ));
    }

    /**
     * An agent's own skills, and the names of the workspace's and of each project's the viewer
     * can see, which it gets when it works there.
     */
    public function forAgent(AiAgent $agent, User $viewer): AgentSkillsData
    {
        $inherited = Skill::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $agent->stack_id)
            ->whereNull('agent_id')
            ->where(fn (Builder $places) => $places
                ->whereNull('container_id')
                ->orWhereHas('container', fn (Builder $containers) => $this->containerViewer->restrict($containers, $viewer)))
            ->with('container:id,public_id,name')
            ->orderBy('name')
            ->get(['id', 'container_id', 'name']);

        return new AgentSkillsData(
            own: array_values($this->in(SkillPlace::agent($agent), $viewer)->all()),
            workspace: array_values($inherited->whereNull('container_id')->map(fn (Skill $skill): string => $skill->name)->all()),
            projects: array_values($inherited->whereNotNull('container_id')
                ->groupBy('container_id')
                ->map(fn (Collection $skills): ProjectSkillNamesData => new ProjectSkillNamesData(
                    public_id: $skills->first()->container->public_id,
                    name: $skills->first()->container->name,
                    names: array_values($skills->map(fn (Skill $skill): string => $skill->name)->all()),
                ))
                ->sortBy(fn (ProjectSkillNamesData $project): string => mb_strtolower($project->name))
                ->all()),
        );
    }

    /**
     * @return Collection<int, SkillData>
     */
    public function forProject(Container $project, User $viewer): Collection
    {
        return $this->in(SkillPlace::project($project), $viewer);
    }
}
