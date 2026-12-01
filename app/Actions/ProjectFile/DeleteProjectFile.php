<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Helpers\BroadcastProjectFileChange;
use App\Models\ProjectFile;

class DeleteProjectFile
{
    public function __construct(
        private readonly BroadcastProjectFileChange $broadcast,
    ) {}

    /**
     * Delete a file: it leaves the project, its search and its tasks straight away, and its bytes
     * are removed `files.purge_after_days` later (`PurgeDeletedProjectFiles`). Callers check the
     * person may delete it: its uploader or a stack admin.
     */
    public function handle(ProjectFile $file): void
    {
        $file->delete();
        $this->broadcast->handle($file);
    }
}
