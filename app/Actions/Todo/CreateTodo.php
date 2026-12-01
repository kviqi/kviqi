<?php

namespace App\Actions\Todo;

use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Todo\Data\CreateTodoData;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\Helpers\GenerateTodoPublicId;
use App\Actions\Todo\Helpers\ResolveLinkableTask;
use App\Models\Task;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateTodo
{
    public function __construct(
        private readonly GenerateTodoPublicId $generateTodoPublicId,
        private readonly ResolveLinkableTask $resolveLinkableTask,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, CreateTodoData $data): TodoData
    {
        $task = $this->resolveOptionalTask($user, $data->task_public_id);

        if ($task !== null) {
            $this->ensureUniqueTaskLink($user, $task);
        }

        $title = $data->title ?? $task?->title;

        if ($title === null || trim($title) === '') {
            throw ValidationException::withMessages([
                'title' => ['The title field is required.'],
            ]);
        }

        $todo = Todo::create([
            'public_id' => $this->generateTodoPublicId->handle(),
            'user_id' => $user->id,
            'task_id' => $task?->id,
            'title' => $title,
            'description' => $data->description,
            'deadline' => $data->deadline,
            'todo_date' => $data->todo_date,
            'remind_at' => $data->remind_at,
        ]);

        $this->broadcastUserChange->handle($user->id, 'todo', $todo->public_id);

        return TodoData::fromModel($todo->fresh(TodoData::relations()));
    }

    private function resolveOptionalTask(User $user, ?string $taskPublicId): ?Task
    {
        if ($taskPublicId === null) {
            return null;
        }

        return $this->resolveLinkableTask->handle($user, $taskPublicId);
    }

    /**
     * @throws ValidationException
     */
    private function ensureUniqueTaskLink(User $user, Task $task): void
    {
        if (
            Todo::query()
                ->where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->whereNull('task_comment_id')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'task_public_id' => ['You already have a personal todo for this task.'],
            ]);
        }
    }
}
