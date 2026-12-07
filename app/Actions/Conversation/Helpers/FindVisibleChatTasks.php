<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Mcp\Access\ToolAccess;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The tasks a person names, by public id, for a chat to be about (`StartChat`, `StartTasksChat`,
 * `UpdateChatTasks`). Only tasks they can see in their own stack count, even for a platform admin
 * (`ToolAccess::withinOwnStack()`), and every one named must be such a task.
 */
class FindVisibleChatTasks
{
    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * The tasks named, without repeats, in the order given.
     *
     * @param  list<string>  $publicIds
     * @param  string  $field  the input the error is about
     * @return Collection<int, Task>
     *
     * @throws ValidationException when a named task is not visible to the person
     */
    public function handle(User $person, array $publicIds, string $field = 'task_public_ids'): Collection
    {
        $publicIds = array_values(array_unique($publicIds));

        if ($publicIds === []) {
            return new Collection;
        }

        $tasks = $this->applyVisibleTasksScope->handle(Task::query(), ToolAccess::withinOwnStack($person))
            ->whereIn('tasks.public_id', $publicIds)
            ->get()
            ->sortBy(fn (Task $task): int|false => array_search($task->public_id, $publicIds, true))
            ->values();

        if ($tasks->count() !== count($publicIds)) {
            throw ValidationException::withMessages([$field => ['One or more tasks are not visible to you.']]);
        }

        return $tasks;
    }
}
