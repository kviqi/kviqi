<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Helpers\BroadcastProjectFileChange;
use App\Enums\ProjectFileStatus;
use App\Jobs\ReadProjectFileJob;
use App\Models\ProjectFile;
use Illuminate\Validation\ValidationException;

class ReReadProjectFile
{
    /**
     * A file still reading may be read again after this many minutes, in case its reading was lost.
     */
    public const int STUCK_AFTER_MINUTES = 10;

    public function __construct(
        private readonly BroadcastProjectFileChange $broadcast,
    ) {}

    /**
     * Read a file's current version again: for one that failed, or that kviqi couldn't read before
     * the workspace had AI settings, or to write its summary again. Callers check the person may
     * update it.
     *
     * @throws ValidationException when it is still being read
     */
    public function handle(ProjectFile $file): ProjectFile
    {
        if ($file->current_version_id === null) {
            throw ValidationException::withMessages(['file' => ['The file has no version to read.']]);
        }

        $started = ProjectFile::query()
            ->withoutGlobalScope('stack')
            ->whereKey($file->id)
            ->where(fn ($files) => $files
                ->where('status', '!=', ProjectFileStatus::Processing)
                ->orWhere('updated_at', '<', now()->subMinutes(self::STUCK_AFTER_MINUTES)))
            ->update(['status' => ProjectFileStatus::Processing, 'unreadable_reason' => null, 'updated_at' => now()]);

        if ($started === 0) {
            throw ValidationException::withMessages(['file' => ['kviqi is still reading this file.']]);
        }

        $file->refresh();
        $this->broadcast->handle($file);

        ReadProjectFileJob::dispatch((int) $file->current_version_id);

        return $file->refresh();
    }
}
