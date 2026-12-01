<?php

namespace App\Jobs;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Helpers\MoveTaskToMainContainer;
use App\Actions\Todo\CreateTodo;
use App\Actions\Todo\Data\CreateTodoData;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CarryOverSprintTasksJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 60, 120];

    public function __construct(
        public readonly string $jobId,
        public readonly int $sourceContainerId,
        public readonly int $targetContainerId,
        public readonly int $actorUserId,
        public readonly bool $includeDone,
    ) {
        $this->onQueue('ai');
    }

    /**
     * Move the source sprint's root tasks, with their subtasks, to the target sprint.
     * Tasks that cannot move stay behind, and the actor gets one todo listing them.
     */
    public function handle(
        MoveTaskToMainContainer $moveTaskToMainContainer,
        BroadcastStackChange $broadcastStackChange,
        CreateTodo $createTodo,
    ): void {
        /** @var User|null $actor */
        $actor = User::query()->find($this->actorUserId);

        /** @var Container|null $source */
        $source = Container::withoutGlobalScope('stack')->find($this->sourceContainerId);

        /** @var Container|null $target */
        $target = Container::withoutGlobalScope('stack')->find($this->targetContainerId);

        if ($actor === null || $source === null || $target === null) {
            Log::warning('CarryOverSprintTasksJob skipped: actor or container not found', [
                'job_id' => $this->jobId,
                'actor_user_id' => $this->actorUserId,
                'source_container_id' => $this->sourceContainerId,
                'target_container_id' => $this->targetContainerId,
            ]);

            return;
        }

        $guard = Auth::guard();
        $previousUser = $guard->hasUser() ? $guard->user() : null;
        $guard->setUser($actor);

        try {
            $failedTasks = $this->moveTasks($source, $target, $moveTaskToMainContainer);
        } finally {
            $previousUser === null ? $guard->forgetUser() : $guard->setUser($previousUser);
        }

        $this->finish($actor, $source, $target, $failedTasks, $createTodo, $broadcastStackChange);
    }

    /**
     * Report and broadcast once the moves are done. A failure here is only logged, so
     * the job is not retried and the report is never created twice.
     *
     * @param  list<string>  $failedTasks
     */
    private function finish(
        User $actor,
        Container $source,
        Container $target,
        array $failedTasks,
        CreateTodo $createTodo,
        BroadcastStackChange $broadcastStackChange,
    ): void {
        try {
            if ($failedTasks !== []) {
                $this->reportFailedTasks($actor, $target, $failedTasks, $createTodo);
            }

            $broadcastStackChange->forStackId((int) $source->stack_id, 'task', $target->public_id);
        } catch (Throwable $exception) {
            Log::error('CarryOverSprintTasksJob could not report its result', [
                'job_id' => $this->jobId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return list<string> a line for each task that could not be moved
     */
    private function moveTasks(
        Container $source,
        Container $target,
        MoveTaskToMainContainer $moveTaskToMainContainer,
    ): array {
        $failedTasks = [];

        Task::query()
            ->where('container_id', $source->id)
            ->whereNull('parent_task_id')
            ->with(['status'])
            ->when(
                ! $this->includeDone,
                fn ($query) => $query->whereHas('status', fn ($statusQuery) => $statusQuery->whereNotIn('type', StatusType::excludedFromWorkload())),
            )
            ->chunkById(100, function ($tasks) use ($moveTaskToMainContainer, $target, &$failedTasks): void {
                foreach ($tasks as $task) {
                    /** @var Task $task */
                    try {
                        $moveTaskToMainContainer->handle($task, $target);
                    } catch (Throwable $exception) {
                        Log::warning('CarryOverSprintTasksJob could not move task', [
                            'job_id' => $this->jobId,
                            'task_id' => $task->id,
                            'message' => $exception->getMessage(),
                        ]);

                        $reason = $exception instanceof ValidationException
                            ? $exception->getMessage()
                            : 'Could not be moved.';

                        $failedTasks[] = "- {$task->title} ({$task->public_id}): {$reason}";
                    }
                }
            });

        return $failedTasks;
    }

    /**
     * @param  list<string>  $failedTasks
     */
    private function reportFailedTasks(User $actor, Container $target, array $failedTasks, CreateTodo $createTodo): void
    {
        $count = count($failedTasks);

        $createTodo->handle($actor, new CreateTodoData(
            title: Str::limit("{$count} ".Str::plural('task', $count)." could not be carried over to {$target->name}", 250),
            description: implode("\n", $failedTasks),
            deadline: null,
            todo_date: null,
            remind_at: null,
            task_public_id: null,
        ));
    }
}
