<?php

namespace App\Actions\AgentLane\Helpers;

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\PullRequest\Helpers\ResolveReviewPullRequest;
use App\Actions\Task\Helpers\TaskActivityActor;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\AgentKind;
use App\Enums\TaskAgentState;
use App\Models\AgentLaneRule;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;

/**
 * Starts the agents that listen on a lane when a task moves into it, however it moved. The task
 * activity log calls it for every move. An agent starts on behalf of the person who moved the task,
 * or, when an agent moved it, the person that agent's run was for, and only if that person may
 * use the agent.
 *
 * An agent never starts from a move it made itself, nor while it is already working on the task.
 * One that listens only when assigned starts only on tasks it is assigned to. A code review agent
 * starts only when the task has a pull request it can review; otherwise it says so on the task.
 * An agent planning the task with someone (`TaskAgentState::Planning`) is left to it: lanes never
 * plan, and starting it would skip the plan.
 */
#[Scoped]
class StartLaneAgents
{
    private bool $paused = false;

    /**
     * The lanes agents listen on, by container id, read once per request.
     *
     * @var array<int, array<mixed>>
     */
    private array $listenedLanes = [];

    public function __construct(
        private readonly TaskActivityActor $taskActivityActor,
        private readonly QueueAgentRun $queueAgentRun,
        private readonly ResolveReviewPullRequest $resolveReviewPullRequest,
        private readonly CreateTaskComment $createTaskComment,
    ) {}

    /**
     * Run the callback without starting any agent, for moves nobody chose a lane for, such as
     * the tasks of a project whose status set changed.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function withoutStarting(callable $callback): mixed
    {
        $wasPaused = $this->paused;
        $this->paused = true;

        try {
            return $callback();
        } finally {
            $this->paused = $wasPaused;
        }
    }

    /**
     * The task moved into the lane. The agents listening there start once the move is saved.
     */
    public function handle(Task $task, Status $lane): void
    {
        if ($this->paused || ! in_array($lane->key, $this->listenedLanes($task->container_id), true)) {
            return;
        }

        $actor = $this->taskActivityActor->actor();
        $requester = $actor?->isAgent() ? $this->taskActivityActor->onBehalfOf() : $actor;

        if ($requester === null || ! $requester->isPerson()) {
            return;
        }

        $taskId = $task->id;
        $actorId = $actor->id;

        DB::afterCommit(fn () => $this->start($taskId, $lane, $actorId, $requester));
    }

    /**
     * Forget the lanes agents listen on in a container, after its rules changed.
     */
    public function forgetListenedLanes(int $containerId): void
    {
        unset($this->listenedLanes[$containerId]);
    }

    /**
     * @return array<mixed>
     */
    private function listenedLanes(int $containerId): array
    {
        return $this->listenedLanes[$containerId] ??= AgentLaneRule::query()
            ->where('container_id', $containerId)
            ->whereNotNull('listen_status_key')
            ->pluck('listen_status_key')
            ->all();
    }

    private function start(int $taskId, Status $lane, int $actorId, User $requester): void
    {
        $task = Task::query()->find($taskId);

        if ($task === null || $task->status_id !== $lane->id) {
            return;
        }

        $rules = AgentLaneRule::query()
            ->where('container_id', $task->container_id)
            ->where('listen_status_key', $lane->key)
            ->whereNotIn('agent_id', AiAgent::query()->where('user_id', $actorId)->select('id'))
            ->whereIn('agent_id', AiAgent::query()->usableBy($requester)->select('id'))
            ->whereNotIn('agent_id', AiRun::query()->ofTask($task)->active()->select('agent_id'))
            ->whereNotIn('agent_id', AiTaskAgentState::query()->withoutGlobalScope('stack')->where('task_id', $task->id)->where('state', TaskAgentState::Planning)->select('agent_id'))
            ->with('agent.user')
            ->get();

        if ($rules->contains('only_when_assigned', true)) {
            $assigneeIds = $task->assignees()->pluck('users.id');
            $rules = $rules->reject(fn (AgentLaneRule $rule): bool => $rule->only_when_assigned && ! $assigneeIds->contains($rule->agent->user_id));
        }

        foreach ($rules as $rule) {
            $agent = $rule->agent;

            if ($agent->kind === AgentKind::CodeReview && $this->resolveReviewPullRequest->handle($task, $agent->stack_id) === null) {
                $this->createTaskComment->handle($agent->user, $task, CreateTaskCommentData::from([
                    'body' => "This task moved to {$lane->name}, but it has no pull request I can review, so I didn't start.",
                ]));

                continue;
            }

            $this->queueAgentRun->onTask($requester, $agent, $task, $agent->kind->lanePrompt($lane->name));
        }
    }
}
