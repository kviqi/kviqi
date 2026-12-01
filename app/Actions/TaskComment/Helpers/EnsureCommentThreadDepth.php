<?php

namespace App\Actions\TaskComment\Helpers;

use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Validation\ValidationException;

class EnsureCommentThreadDepth
{
    /**
     * Resolve and validate that a parent comment is a root on the same task.
     *
     * @throws ValidationException
     */
    public function handle(Task $task, ?string $parentPublicId): ?TaskComment
    {
        if ($parentPublicId === null) {
            return null;
        }

        $parent = TaskComment::query()
            ->where('public_id', $parentPublicId)
            ->first();

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_public_id' => ['The selected parent comment is invalid.'],
            ]);
        }

        if ((int) $parent->task_id !== (int) $task->id) {
            throw ValidationException::withMessages([
                'parent_public_id' => ['The parent comment does not belong to this task.'],
            ]);
        }

        if ($parent->parent_id !== null) {
            throw ValidationException::withMessages([
                'parent_public_id' => ['Replies can only be nested one level deep.'],
            ]);
        }

        return $parent;
    }
}
