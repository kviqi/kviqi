<?php

namespace App\Actions\AgentGateway\Helpers;

use App\Enums\ContainerVisibility;
use App\Enums\ConversationKind;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use App\Mcp\Access\ToolAccess;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunToken;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;

/**
 * The run behind the current tool gateway request, and what it may reach.
 *
 * A run sees what the person who asked for it could see, but only in the run's
 * stack, and only in stack-wide containers plus the containers its own task is
 * placed in, and those of the tasks its conversation is about. Invited-only
 * containers stay out unless one of those tasks is in them, or the run answers the
 * person in their own direct conversation with the agent. It writes only on its
 * own task, the tasks its conversation is about, and their subtasks, and calls only
 * the tools granted on its token. A run with its own grant (a routine's run) also reaches its
 * scope, writes only on tasks there, and does with each tool what its grant says. The agent's own user is
 * never a container member, so it is not used for visibility.
 *
 * Bound as a scoped instance: `AuthenticateRunToken` sets it once per request.
 */
class RunGatewayContext extends ToolAccess
{
    private ?AiRunToken $token = null;

    private ?User $viewer = null;

    private ?bool $answersPrivately = null;

    /**
     * Act for this live token, loaded with `attempt.run.agent.user` and `attempt.run.requester`.
     */
    public function actFor(AiRunToken $token): void
    {
        // Tools on this request act for the run, not for a signed-in person.
        app()->instance(ToolAccess::class, $this);
        $this->token = $token;
        $this->viewer = null;
        $this->answersPrivately = null;
        $this->forgetAllowedContainers();
    }

    /**
     * The outside tools the run's token grants, by their gateway names: those that aren't kviqi's own.
     *
     * @return list<string>
     */
    public function outsideToolNames(): array
    {
        return array_values(array_filter($this->token->tools ?? [], fn (string $tool): bool => GatewayTool::tryFrom($tool) === null));
    }

    public function grants(string $tool): bool
    {
        return $this->token !== null && in_array($tool, $this->token->tools, true);
    }

    /**
     * The agent's own non-login user, which `AuthenticateRunToken` signs in for the call.
     */
    public function author(): User
    {
        $agent = $this->run()->agent?->user;

        return $agent ?? throw new AuthenticationException('No agent is signed in.');
    }

    /**
     * @throws AuthenticationException when no run token was accepted for this request
     */
    public function run(): AiRun
    {
        return $this->attempt()->run;
    }

    /**
     * The attempt the run token belongs to.
     *
     * @throws AuthenticationException when no run token was accepted for this request
     */
    public function attempt(): AiRunAttempt
    {
        if ($this->token === null) {
            throw new AuthenticationException('No run token.');
        }

        return $this->token->attempt;
    }

    /**
     * The person whose visibility the run has, limited to the run's stack. A platform
     * admin's bypass would reach other stacks, so they get a stack admin's view instead.
     * The copy is never saved.
     *
     * @throws AuthorizationException when the requester is gone or no longer in the run's stack
     */
    public function viewer(): User
    {
        if ($this->viewer !== null) {
            return $this->viewer;
        }

        $run = $this->run();
        $requester = $run->requester;

        if ($requester === null || ! $requester->isPerson() || (int) $requester->stack_id !== (int) $run->stack_id) {
            throw new AuthorizationException('The person who started this run can no longer see this workspace.');
        }

        return $this->viewer = self::withinOwnStack($requester);
    }

    /**
     * The containers a run could reach: stack-wide ones, and its own (`AiRun::ownContainerIds()`):
     * those holding its task, or a task its conversation is about, as its main container or a
     * secondary placement, the project whose channel it answers in, and its scope. Every one,
     * when a run without its own grant `answersPrivately()`.
     *
     * @return Builder<Container>
     */
    protected function candidateContainers(): Builder
    {
        $run = $this->run();

        return Container::query()
            ->withoutGlobalScope('stack')
            ->unless(! $run->hasOwnGrant() && $this->answersPrivately(), function (Builder $containers) use ($run): void {
                $ownContainerIds = $run->ownContainerIds();

                $containers->where(fn (Builder $reachable) => $reachable
                    ->where('visibility', ContainerVisibility::Stack->value)
                    ->when($ownContainerIds !== [], fn (Builder $own) => $own->orWhereIn('id', $ownContainerIds)));
            });
    }

    /**
     * The run's own task, when it has one this run may still reach.
     *
     * @throws AuthorizationException when the run has no task, or can no longer reach it
     */
    public function runTask(): Task
    {
        if ($this->run()->task_id === null) {
            throw new AuthorizationException('This run has no task.');
        }

        return $this->runTaskOrNull() ?? throw new AuthorizationException('Your task is no longer visible to this run.');
    }

    /**
     * Whether the run may save a file in this container (`save_project_file`): one it can reach
     * (`allowedContainerIds()`) and may write in (`AiRun::writableContainerIds()`), or any
     * reachable container when a run without its own grant `answersPrivately()`.
     */
    public function canSaveFileIn(Container $container): bool
    {
        if (! in_array((int) $container->id, $this->allowedContainerIds(), true)) {
            return false;
        }

        if (! $this->run()->hasOwnGrant() && $this->answersPrivately()) {
            return true;
        }

        return in_array((int) $container->id, $this->run()->writableContainerIds(), true);
    }

    /**
     * The run's own task, while this run may still reach it, or null.
     */
    public function runTaskOrNull(): ?Task
    {
        $runTaskId = $this->run()->task_id;

        return $runTaskId === null ? null : $this->reachableTasks()->whereKey($runTaskId)->first();
    }

    /**
     * The conversation this run answers in, while the person who started it is still in it.
     *
     * @throws AuthorizationException when the run answers in no conversation, or no longer may read it
     */
    public function runConversation(): Conversation
    {
        $run = $this->run();

        if ($run->conversation_id === null) {
            throw new AuthorizationException('This run is not answering in a conversation.');
        }

        return Conversation::query()
            ->withoutGlobalScope('stack')
            ->whereKey($run->conversation_id)
            ->where('stack_id', $run->stack_id)
            ->withParticipant($this->viewer())
            ->first()
            ?? throw new AuthorizationException('Your conversation is no longer visible to this run.');
    }

    /**
     * Whether the run may be told a routine's private parts: its instructions, scope, where its
     * answer goes, and its runs' answers and emails. Only when it `answersPrivately()`, and the
     * routine's scope is one the run can reach.
     */
    public function mayShowRoutine(AiRoutine $routine): bool
    {
        return $this->answersPrivately() && ($routine->container_id === null || in_array((int) $routine->container_id, $this->allowedContainerIds(), true));
    }

    /**
     * Whether the run answers the person in their own direct conversation with the agent, so
     * only that person reads what it says.
     */
    protected function answersPrivately(): bool
    {
        $conversationId = $this->run()->conversation_id;

        return $this->answersPrivately ??= $conversationId !== null && Conversation::query()
            ->withoutGlobalScope('stack')
            ->whereKey($conversationId)
            ->where('kind', ConversationKind::Direct)
            ->exists();
    }

    /**
     * What the run may do with this tool: act, propose, or nothing (`AiRun::toolMode()`).
     */
    public function mode(GatewayTool $tool): RoutinePermission
    {
        return $this->run()->toolMode($tool);
    }

    /**
     * Whether the run has its own grant, as a routine's run has, so its tools may take more
     * (such as messaging other people) and write only in its scope.
     */
    public function hasOwnGrant(): bool
    {
        return $this->token !== null && $this->run()->hasOwnGrant();
    }

    /**
     * What the run may do with a tool that writes on this task: its mode for the tool
     * (`mode()`), except that a run without its own grant asks first instead of doing it on a
     * task it writes on only because its conversation is about it, or a subtask of one. Its own
     * task and that task's subtasks keep the tool's mode, as a routine's run keeps its grant.
     */
    public function modeOn(GatewayTool $tool, Task $task): RoutinePermission
    {
        $mode = $this->mode($tool);
        $run = $this->run();

        if ($mode !== RoutinePermission::DoIt || $run->hasOwnGrant()) {
            return $mode;
        }

        $isOwnTaskOrSubtask = $run->task_id !== null
            && in_array((int) $run->task_id, [(int) $task->id, (int) $task->parent_task_id], true);

        return $isOwnTaskOrSubtask ? $mode : RoutinePermission::AskFirst;
    }

    /**
     * The line a tool's description adds when the run's own grant changes what the tool does.
     */
    public function modeNote(GatewayTool $tool): string
    {
        if (! $this->hasOwnGrant()) {
            return '';
        }

        return match ($this->mode($tool)) {
            RoutinePermission::AskFirst => 'For this run it needs approval: it becomes an approval card for the person you work for, and the tool returns "pending" with an approval id; carry on or end your run as normal.',
            RoutinePermission::DoIt => 'For this run it happens straight away, with no approval, as the person you work for: the tool returns "done".',
            RoutinePermission::Off => '',
        };
    }

    /**
     * A run writes on its own task, the tasks the conversation it answers in is about
     * (`AiRun::attachedTaskIds()`), their subtasks, any task in the container its conversation
     * belongs to (a project channel or container chat), and any reachable task when it answers
     * privately in the requester's direct inbox conversation (`modeOn()` still asks first on
     * every task other than the run's own task and its subtasks). A run with its own grant
     * writes only on tasks in its scope, and on none without one.
     */
    protected function canWriteOn(Task $task): bool
    {
        $run = $this->run();

        if ($run->hasOwnGrant()) {
            return $run->scope_container_id !== null && $task->isPlacedIn((int) $run->scope_container_id);
        }

        if ($this->answersPrivately()) {
            return true;
        }

        $writableTaskIds = $run->attachedTaskIds();

        if ($run->task_id !== null) {
            $writableTaskIds = [(int) $run->task_id, ...$writableTaskIds];
        }

        if (in_array((int) $task->id, $writableTaskIds, true)
            || ($task->parent_task_id !== null && in_array((int) $task->parent_task_id, $writableTaskIds, true))) {
            return true;
        }

        $conversationContainerId = $run->conversationContainerId();

        return $conversationContainerId !== null && $task->isPlacedIn($conversationContainerId);
    }

    protected function audience(): string
    {
        return 'this run';
    }
}
