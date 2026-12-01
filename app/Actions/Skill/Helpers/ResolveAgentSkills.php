<?php

namespace App\Actions\Skill\Helpers;

use App\Actions\Routine\Helpers\BuiltInRoutineSkills;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Skill;
use Illuminate\Support\Collection;

class ResolveAgentSkills
{
    public function __construct(
        private readonly BuiltInRoutineSkills $builtInRoutineSkills,
    ) {}

    /**
     * The skills an agent gets for work in `project`, or outside any project, by name: the
     * workspace's, the project's and its own. On a name clash the most specific one wins: its
     * own, then the project's, then the workspace's.
     *
     * @return Collection<string, Skill>
     */
    public function handle(AiAgent $agent, ?Container $project = null): Collection
    {
        return $this->forIds((int) $agent->stack_id, $agent->id, $project?->id);
    }

    /**
     * The same, by the agent's stack and id and the project's id. Built-in routine skills named
     * in `$builtInNames` come at the lowest level, so any skill of the same name wins.
     *
     * @param  list<string>  $builtInNames
     * @return Collection<string, Skill>
     */
    public function forIds(int $stackId, int $agentId, ?int $projectId, array $builtInNames = []): Collection
    {
        $builtIn = collect($builtInNames)
            ->map(fn (string $name): ?Skill => $this->builtInRoutineSkills->find($name))
            ->filter();

        return $builtIn->concat(Skill::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $stackId)
            ->where(fn ($skills) => $skills
                ->where(fn ($workspace) => $workspace->whereNull('container_id')->whereNull('agent_id'))
                ->orWhere('agent_id', $agentId)
                ->when($projectId !== null, fn ($skills) => $skills->orWhere('container_id', $projectId)))
            ->get()
            ->sortBy(fn (Skill $skill): int => $skill->level()->specificity()))
            ->keyBy('name')
            ->sortKeys();
    }
}
