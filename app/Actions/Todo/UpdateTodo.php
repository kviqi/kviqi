<?php

namespace App\Actions\Todo;

use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\Data\UpdateTodoData;
use App\Actions\Todo\Helpers\ResolveLinkableTask;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class UpdateTodo
{
    public function __construct(
        private readonly ResolveLinkableTask $resolveLinkableTask,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, Todo $todo, UpdateTodoData $data): TodoData
    {
        $taskId = $this->resolveTaskId($user, $todo, $data->task_public_id);

        $todo->update([
            'title' => $data->title,
            'description' => $data->description,
            'deadline' => $data->deadline,
            'todo_date' => $data->todo_date,
            'remind_at' => $data->remind_at,
            'task_id' => $taskId,
        ]);

        $this->broadcastUserChange->handle($user->id, 'todo', $todo->public_id);

        return TodoData::fromModel($todo->fresh(TodoData::relations()));
    }

    /**
     * @throws ValidationException
     */
    private function resolveTaskId(User $user, Todo $todo, ?string $taskPublicId): ?int
    {
        if ($taskPublicId === null) {
            return null;
        }

        $task = $this->resolveLinkableTask->handle($user, $taskPublicId);

        if (
            (int) $todo->task_id !== (int) $task->id
            && Todo::query()
                ->where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->whereNull('task_comment_id')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'task_public_id' => ['You already have a personal todo for this task.'],
            ]);
        }

        return $task->id;
    }
}
