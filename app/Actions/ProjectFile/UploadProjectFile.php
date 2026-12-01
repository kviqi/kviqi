<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Helpers\BroadcastProjectFileChange;
use App\Actions\ProjectFile\Helpers\GenerateProjectFilePublicId;
use App\Actions\ProjectFile\Helpers\ProjectFileFormats;
use App\Actions\ProjectFile\Helpers\ResolveFileTarget;
use App\Actions\ProjectFile\Helpers\StoreProjectFileVersion;
use App\Actions\Task\Helpers\ResolveTaskViewContainer;
use App\Enums\ProjectFileStatus;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UploadProjectFile
{
    public function __construct(
        private readonly GenerateProjectFilePublicId $generatePublicId,
        private readonly StoreProjectFileVersion $storeProjectFileVersion,
        private readonly ResolveFileTarget $resolveFileTarget,
        private readonly ResolveTaskViewContainer $resolveTaskViewContainer,
        private readonly ProjectFileFormats $formats,
        private readonly BroadcastProjectFileChange $broadcast,
    ) {}

    /**
     * Add a file to a project, or to a task (and a comment on it). A file on a task goes into
     * the project the uploader sees the task in (`ResolveTaskViewContainer`), so it is never put
     * where they can't see it. kviqi reads it once it is saved (`ReadProjectFileJob`). The
     * contents are an upload, or the bytes the personal MCP sends, with the name and type it
     * gives. Callers check that the person can see the project or task, and the size.
     *
     * @throws ValidationException when the comment isn't on the task
     */
    public function handle(User $uploader, Container|Task $target, UploadedFile|string $contents, ?string $name = null, ?string $mimeType = null, ?string $commentPublicId = null): ProjectFile
    {
        $task = $target instanceof Task ? $target : null;
        $comment = $this->resolveFileTarget->comment($task, $commentPublicId);
        $container = $task === null ? $target : $this->resolveTaskViewContainer->handle($task, $uploader);

        return $this->store(uploader: $uploader, container: $container, task: $task, commentId: $comment?->id, contents: $contents, name: $name, mimeType: $mimeType);
    }

    /**
     * A file an agent saved for the person its run works for (`save_project_file`): by the
     * agent's user, so it shows who wrote it, for `$requester`, who may delete it as well. It
     * goes into `$container`, on `$task`. Callers check the run may save there, and that the
     * task is placed in the container.
     */
    public function forAgent(User $agentUser, User $requester, Container $container, ?Task $task, string $contents, string $name): ProjectFile
    {
        return $this->store(uploader: $agentUser, container: $container, task: $task, commentId: null, contents: $contents, name: $name, mimeType: null, requester: $requester);
    }

    private function store(User $uploader, Container $container, ?Task $task, ?int $commentId, UploadedFile|string $contents, ?string $name, ?string $mimeType, ?User $requester = null): ProjectFile
    {
        $name = $this->formats->cleanName($name ?? ($contents instanceof UploadedFile ? $contents->getClientOriginalName() : 'file'));
        $mimeType = $this->formats->mimeTypeFor($mimeType ?? ($contents instanceof UploadedFile ? $contents->getMimeType() : null), $name);

        $file = DB::transaction(function () use ($uploader, $requester, $container, $task, $commentId, $name, $contents, $mimeType): ProjectFile {
            $file = ProjectFile::query()->create([
                'public_id' => $this->generatePublicId->handle(),
                'stack_id' => $container->stack_id,
                'container_id' => $container->id,
                'uploaded_by' => $uploader->id,
                'requested_by' => $requester?->id,
                'task_id' => $task?->id,
                'comment_id' => $commentId,
                'name' => $name,
                'status' => ProjectFileStatus::Processing,
            ]);

            $this->storeProjectFileVersion->handle($file, $uploader, $contents, $mimeType);

            return $file;
        });

        $this->broadcast->handle($file, $container, $task);

        return $file->refresh();
    }
}
