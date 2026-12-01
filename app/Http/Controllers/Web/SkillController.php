<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\ListAgents;
use App\Actions\AgentRuntime\ListOwnRuntimes;
use App\Actions\Skill\CreateSkill;
use App\Actions\Skill\Data\ImportedSkillData;
use App\Actions\Skill\Data\ImportSkillData;
use App\Actions\Skill\Data\SaveSkillData;
use App\Actions\Skill\DeleteSkill;
use App\Actions\Skill\Helpers\SkillPlace;
use App\Actions\Skill\ListSkills;
use App\Actions\Skill\ReadSkillImport;
use App\Actions\Skill\UpdateSkill;
use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SkillController extends Controller
{
    public function __construct(
        private readonly ListSkills $listSkills,
        private readonly ListAgents $listAgents,
        private readonly ListOwnRuntimes $listOwnRuntimes,
        private readonly CreateSkill $createSkill,
        private readonly UpdateSkill $updateSkill,
        private readonly DeleteSkill $deleteSkill,
        private readonly ReadSkillImport $readSkillImport,
    ) {}

    /** Render the workspace's skills, which every agent gets, in the Agents section. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Skill::class);

        return Inertia::render('agents/skills', [
            'skills' => fn () => $this->listSkills->in(SkillPlace::workspace($request->user()->stack_id), $request->user()),
            'agents' => fn () => $this->listAgents->handle($request->user()),
            'runtimes' => fn () => $this->listOwnRuntimes->handle($request->user()),
        ]);
    }

    /** Make a skill for the workspace, for every agent working in a project, or for one agent. */
    public function store(SaveSkillData $data, Request $request, ?Container $container = null, ?AiAgent $agent = null): RedirectResponse
    {
        $place = match (true) {
            $agent !== null => SkillPlace::agent($agent),
            $container !== null => SkillPlace::project($container),
            default => SkillPlace::workspace($request->user()->stack_id),
        };
        Gate::authorize('create', [Skill::class, $place]);

        $this->createSkill->handle($request->user(), $place, $data);

        return redirect()->back();
    }

    /** Read a skill from a dropped SKILL.md or a GitHub or skills.sh link, to look over before saving. */
    public function import(ImportSkillData $data, Request $request): ImportedSkillData
    {
        Gate::authorize('viewAny', Skill::class);

        return $this->readSkillImport->handle($request->user(), $data);
    }

    /** Change a skill. */
    public function update(SaveSkillData $data, Skill $skill): RedirectResponse
    {
        Gate::authorize('update', $skill);

        $this->updateSkill->handle($skill, $data);

        return redirect()->back();
    }

    /** Delete a skill. */
    public function destroy(Skill $skill): RedirectResponse
    {
        Gate::authorize('delete', $skill);

        $this->deleteSkill->handle($skill);

        return redirect()->back();
    }
}
