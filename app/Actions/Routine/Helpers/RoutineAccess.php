<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Conversation\Helpers\ResolveMessageRecipient;
use App\Actions\Routine\Data\RoutineDeliveryData;
use App\Actions\Skill\Helpers\ResolveAgentSkills;
use App\Actions\Task\Helpers\VisibleTask;
use App\Enums\AgentKind;
use App\Enums\RoutineDeliveryKind;
use App\Mcp\Access\ToolAccess;
use App\Models\AiAgent;
use App\Models\AiRoutine;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * The fences a routine sits inside, checked when it is made or changed, and again each time it
 * starts: its agent is one the owner may run, its scope is a container the owner can see, and
 * its answer goes somewhere the owner can reach. Every check is as the owner, kept to their own
 * stack (a platform admin gets a stack admin's view).
 */
class RoutineAccess
{
    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
        private readonly VisibleTask $visibleTask,
        private readonly ResolveAgentSkills $resolveAgentSkills,
        private readonly ResolveMessageRecipient $resolveMessageRecipient,
    ) {}

    /**
     * An agent the owner may run that can do routines: their own or a shared one, active,
     * and a general agent, since routines don't change code.
     *
     * @throws ValidationException
     */
    public function agent(User $owner, string $publicId): AiAgent
    {
        $agent = $this->usableAgents($owner)->where('public_id', $publicId)->first();

        if ($agent === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['Pick an active agent you may run: one of your own, or a shared one.'],
            ]);
        }

        if ($agent->kind !== AgentKind::General) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['Routines run general agents only, since they don\'t change code. Pick a general agent.'],
            ]);
        }

        return $agent;
    }

    /**
     * The project, list or sprint the routine covers, if it has one.
     *
     * @throws ValidationException
     */
    public function scope(User $owner, ?string $publicId): ?Container
    {
        if ($publicId === null) {
            return null;
        }

        return $this->visibleContainers($owner)->where('public_id', $publicId)->first(['id', 'public_id', 'name', 'stack_id'])
            ?? throw ValidationException::withMessages([
                'container_public_id' => ['No project, list or sprint with that id is visible to you.'],
            ]);
    }

    /**
     * The skills, which must be ones the agent already gets in the scope (or outside any), or
     * kviqi's built-in routine skills.
     *
     * @param  list<string>  $skillNames
     *
     * @throws ValidationException
     */
    public function ensureSkills(AiAgent $agent, ?Container $scope, array $skillNames): void
    {
        if ($skillNames === []) {
            return;
        }

        $available = $this->resolveAgentSkills->forIds((int) $agent->stack_id, (int) $agent->id, $scope === null ? null : (int) $scope->id, $skillNames);
        $missing = array_values(array_filter($skillNames, fn (string $name): bool => ! $available->has($name)));

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'skill_names' => [$agent->name.' doesn\'t get '.(count($missing) === 1 ? 'a skill called ' : 'skills called ').implode(', ', $missing).'. Use the names of skills it already gets, from list_skills, or of kviqi\'s built-in routine skills, from list_routine_templates.'],
            ]);
        }
    }

    /**
     * Check the answer goes somewhere the owner can reach.
     *
     * @throws ValidationException
     */
    public function ensureDelivery(User $owner, RoutineDeliveryData $delivery, ?Container $scope): void
    {
        if ($delivery->kind === RoutineDeliveryKind::Channel && $this->deliveryConversation($owner, $delivery) === null) {
            throw ValidationException::withMessages(['delivery.conversation' => ['You are not in a chat or channel with that id.']]);
        }

        if ($delivery->kind === RoutineDeliveryKind::Task && $this->deliveryTask($owner, $delivery, $scope) === null) {
            throw ValidationException::withMessages(['delivery.task' => [$scope === null
                ? 'No task with that id is visible to you.'
                : 'No task with that id is visible to you in the routine\'s scope.']]);
        }
    }

    /**
     * The routine as its owner may run it now, or, when they may not, why, as a clause such
     * as "its owner can no longer run its agent", for callers to put in a sentence.
     */
    public function resolve(AiRoutine $routine): ResolvedRoutine|string
    {
        $owner = $routine->owner;

        if ($owner === null || ! $owner->isPerson() || (int) $owner->stack_id !== (int) $routine->stack_id) {
            return 'its owner is no longer in the workspace';
        }

        if (! $owner->canUseRoutines()) {
            return 'its owner can no longer use routines';
        }

        $agent = $this->usableAgents($owner)->whereKey($routine->agent_id)->first();

        if ($agent === null) {
            return 'its owner can no longer run its agent';
        }

        $scope = null;

        if ($routine->container_id !== null) {
            $scope = $this->visibleContainers($owner)->whereKey($routine->container_id)->first(['id', 'public_id', 'name', 'stack_id']);

            if ($scope === null) {
                return 'its owner can no longer see its project';
            }
        }

        $delivery = $routine->deliveryData();
        $deliverTo = match ($delivery->kind) {
            RoutineDeliveryKind::Inbox, RoutineDeliveryKind::Email => null,
            RoutineDeliveryKind::Channel => $this->deliveryConversation($owner, $delivery) ?? 'its owner is no longer in the chat its answer goes to',
            RoutineDeliveryKind::Task => $this->deliveryTask($owner, $delivery, $scope) ?? 'its owner can no longer see the task its answer goes to',
        };

        return is_string($deliverTo) ? $deliverTo : new ResolvedRoutine($owner, $agent, $scope, $deliverTo);
    }

    private function deliveryConversation(User $owner, RoutineDeliveryData $delivery): ?Conversation
    {
        return $this->resolveMessageRecipient->conversation($owner, (string) $delivery->conversation);
    }

    /**
     * A task the owner can see, inside the scope when there is one.
     */
    private function deliveryTask(User $owner, RoutineDeliveryData $delivery, ?Container $scope): ?Task
    {
        $task = $this->visibleTask->handle(
            ToolAccess::withinOwnStack($owner),
            Task::query()->where('public_id', (string) $delivery->task)->first(),
        );

        return $task !== null && ($scope === null || $task->isPlacedIn((int) $scope->id)) ? $task : null;
    }

    /**
     * @return Builder<AiAgent>
     */
    private function usableAgents(User $owner): Builder
    {
        return AiAgent::query()
            ->withoutGlobalScope('stack')
            ->with(['user', 'runtime'])
            ->usableBy(ToolAccess::withinOwnStack($owner));
    }

    /**
     * @return Builder<Container>
     */
    private function visibleContainers(User $owner): Builder
    {
        return $this->applyVisibleContainersScope->handle(
            Container::query()->withoutGlobalScope('stack'),
            ToolAccess::withinOwnStack($owner),
        );
    }
}
