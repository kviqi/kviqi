<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\AgentQuestion\Helpers\ClearTaskAgentStates;
use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRun\CreateAgentRun;
use App\Actions\AgentRun\Data\CreateAgentRunData;
use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Enums\ActivityKind;
use App\Enums\UserKind;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignTaskUsers
{
    public function __construct(
        private readonly ClearTaskAgentStates $clearTaskAgentStates,
        private readonly CreateAgentRun $createAgentRun,
        private readonly QueueAgentRun $queueAgentRun,
        private readonly CancelAgentRun $cancelAgentRun,
        private readonly NotifyActivity $notifyActivity,
    ) {}

    /**
     * Set who is assigned to a task. Newly assigned agents start working once the
     * change is committed, agents that were removed stop, and newly assigned people are told. A
     * newly assigned coding agent set to plan first (`AiAgent::$plan_first`, or `$planFirst` for
     * this assignment) plans the task with the actor instead (`QueueAgentRun::planOnTask()`),
     * unless it can't (`AiAgent::canPlanFirst()`).
     *
     * @param  array<int, int>  $assigneeIds
     * @param  bool|null  $planFirst  whether the coding agents newly assigned plan first; null for each one's setting
     *
     * @throws ValidationException when someone newly assigns an agent they can't start
     */
    public function handle(User $actor, Task $task, array $assigneeIds, ?bool $planFirst = null): void
    {
        $previousIds = $task->assignees()->pluck('users.id')->all();
        $addedIds = array_values(array_diff($assigneeIds, $previousIds));
        $removedIds = array_values(array_diff($previousIds, $assigneeIds));

        $this->ensureAgentsAllowed($actor, $addedIds);

        $task->assignees()->sync($assigneeIds);

        if ($addedIds !== [] || $removedIds !== []) {
            DB::afterCommit(function () use ($actor, $task, $addedIds, $removedIds, $planFirst): void {
                $this->startAgents($actor, $task, $addedIds, $planFirst);
                $this->stopAgents($task, $removedIds);
                $this->notifyActivity->handle(
                    User::query()->whereKey($addedIds)->get(),
                    $actor,
                    ActivityKind::Assigned,
                    $task,
                    "{$actor->name} assigned you",
                );
            });
        }
    }

    /**
     * Agents are personal, so a person can only newly assign agents they can start.
     *
     * @param  array<int, int>  $addedIds
     *
     * @throws ValidationException
     */
    private function ensureAgentsAllowed(User $actor, array $addedIds): void
    {
        $agentUserIds = User::query()
            ->whereKey($addedIds)
            ->where('kind', UserKind::Agent)
            ->pluck('id');

        $usableCount = AiAgent::query()
            ->usableBy($actor)
            ->whereIn('user_id', $agentUserIds)
            ->count();

        if ($usableCount !== $agentUserIds->count()) {
            throw ValidationException::withMessages([
                'assignee_emails' => ['You can only assign active agents that are yours or shared.'],
            ]);
        }
    }

    /**
     * @param  array<int, int>  $addedIds
     */
    private function startAgents(User $actor, Task $task, array $addedIds, ?bool $planFirst): void
    {
        AiAgent::query()
            ->usableBy($actor)
            ->whereIn('user_id', $addedIds)
            ->whereDoesntHave('runs', fn ($runs) => $runs->ofTask($task)->active())
            ->with(['runtime' => fn ($runtime) => $runtime->withoutGlobalScopes()])
            ->get()
            ->each(function (AiAgent $agent) use ($actor, $task, $planFirst): void {
                if (($planFirst ?? $agent->plan_first) && $agent->canPlanFirst()) {
                    $this->queueAgentRun->planOnTask($actor, $agent, $task);

                    return;
                }

                $this->createAgentRun->handle($actor, $task, CreateAgentRunData::from([
                    'agent_public_id' => $agent->public_id,
                    'prompt' => $agent->kind->assignmentPrompt(),
                ]));
            });
    }

    /**
     * @param  array<int, int>  $removedIds
     */
    private function stopAgents(Task $task, array $removedIds): void
    {
        $agentIds = AiAgent::withTrashed()->whereIn('user_id', $removedIds)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();

        if ($agentIds === []) {
            return;
        }

        $this->clearTaskAgentStates->handle((int) $task->id, $agentIds);

        AiRun::query()
            ->ofTask($task)
            ->active()
            ->whereIn('agent_id', $agentIds)
            ->get()
            ->each(fn (AiRun $run) => $this->cancelAgentRun->handle($run));
    }
}
