<?php

namespace App\Policies;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Skill\Helpers\SkillPlace;
use App\Enums\SkillLevel;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class SkillPolicy
{
    public function __construct(
        private readonly ContainerViewer $containerViewer,
    ) {}

    /** Anyone in a workspace sees its skills listed. */
    public function viewAny(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * Anyone in the workspace makes a workspace skill, anyone who can see a project makes one for
     * it, and whoever may change an agent makes its own skills.
     */
    public function create(User $user, SkillPlace $place): bool
    {
        if ($place->stackId !== (int) $user->stack_id) {
            return false;
        }

        return match ($place->level()) {
            SkillLevel::Agent => Gate::forUser($user)->allows('update', $place->agent),
            SkillLevel::Project => $this->containerViewer->allows($user, $place->project),
            SkillLevel::Workspace => true,
        };
    }

    /** Whoever sees where the skill belongs: its workspace, its project or its agent. */
    public function view(User $user, Skill $skill): bool
    {
        if ((int) $skill->stack_id !== (int) $user->stack_id) {
            return false;
        }

        return match ($skill->level()) {
            SkillLevel::Workspace => true,
            SkillLevel::Project => $this->containerViewer->allows($user, $skill->container),
            SkillLevel::Agent => $skill->agent->isViewableBy($user),
        };
    }

    /**
     * An agent's own skills follow who may change the agent. A workspace or project skill is
     * changed by the person who made it, or a stack admin.
     */
    public function update(User $user, Skill $skill): bool
    {
        if (! $this->view($user, $skill)) {
            return false;
        }

        return $skill->level() === SkillLevel::Agent
            ? Gate::forUser($user)->allows('update', $skill->agent)
            : self::isMakerOrAdmin($user, $skill);
    }

    public function delete(User $user, Skill $skill): bool
    {
        return $this->update($user, $skill);
    }

    /** The rule for a workspace or project skill, for lists that already know the viewer sees them. */
    public static function isMakerOrAdmin(User $user, Skill $skill): bool
    {
        return (int) $skill->created_by === (int) $user->id || $user->isStackAdmin();
    }
}
