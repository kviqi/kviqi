<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Data\AttachProjectFileData;
use App\Actions\ProjectFile\Helpers\BroadcastProjectFileChange;
use App\Actions\ProjectFile\Helpers\ResolveFileTarget;
use App\Models\ProjectFile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AttachProjectFile
{
    public function __construct(
        private readonly ResolveFileTarget $resolveFileTarget,
        private readonly BroadcastProjectFileChange $broadcast,
    ) {}

    /**
     * Show a file on a task in its project, and optionally on one of the task's comments, or,
     * with no task, take it off the task it was on. It stays in the project either way. Callers
     * check the person may update the file.
     *
     * @throws ValidationException when the task isn't one the person can see in the file's project, or the comment isn't on it
     */
    public function handle(User $user, ProjectFile $file, AttachProjectFileData $data): ProjectFile
    {
        $task = $data->task_public_id === null ? null : Task::query()->where('public_id', $data->task_public_id)->first();

        if ($data->task_public_id !== null && ($task === null || Gate::forUser($user)->denies('view', $task) || ! $task->isPlacedIn($file->container_id))) {
            throw ValidationException::withMessages(['task_public_id' => ['The task is not in this file\'s project.']]);
        }

        $comment = $this->resolveFileTarget->comment($task, $data->comment_public_id);

        $file->update(['task_id' => $task?->id, 'comment_id' => $comment?->id]);
        $this->broadcast->handle($file);

        return $file;
    }
}
