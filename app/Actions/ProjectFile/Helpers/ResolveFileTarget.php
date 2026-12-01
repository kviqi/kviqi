<?php

namespace App\Actions\ProjectFile\Helpers;

use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Validation\ValidationException;

class ResolveFileTarget
{
    /**
     * The comment on the task with this public id, when one is named.
     *
     * @throws ValidationException when there is a comment but no task, or the comment isn't on the task
     */
    public function comment(?Task $task, ?string $commentPublicId): ?TaskComment
    {
        if ($commentPublicId === null) {
            return null;
        }

        $comment = $task === null ? null : TaskComment::query()->where('task_id', $task->id)->where('public_id', $commentPublicId)->first();

        return $comment ?? throw ValidationException::withMessages(['comment_public_id' => ['The comment is not on this task.']]);
    }
}
