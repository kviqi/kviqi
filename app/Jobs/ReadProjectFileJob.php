<?php

namespace App\Jobs;

use App\Actions\ProjectFile\Helpers\BroadcastProjectFileChange;
use App\Actions\ProjectFile\Helpers\ReadProjectFileVersion;
use App\Enums\ProjectFileStatus;
use App\Models\ProjectFile;
use App\Models\ProjectFileVersion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Reads a project file's new version: its summary, chunks and search (`ReadProjectFileVersion`).
 */
#[Tries(1)]
#[Timeout(self::TIMEOUT_SECONDS)]
class ReadProjectFileJob implements ShouldQueue
{
    use Queueable;

    /**
     * How long reading one file may take: the AI reading a PDF, and a summary.
     */
    public const int TIMEOUT_SECONDS = 300;

    /**
     * How long a queue waits before it hands a job that hasn't finished to another worker. It
     * must be longer than any job runs, or a long read runs twice; `config/queue.php` uses it.
     */
    public const int RETRY_AFTER_SECONDS = self::TIMEOUT_SECONDS + 60;

    public function __construct(
        public readonly int $versionId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(ReadProjectFileVersion $readProjectFileVersion): void
    {
        $version = ProjectFileVersion::query()->find($this->versionId);

        if ($version !== null) {
            $readProjectFileVersion->handle($version);
        }
    }

    /**
     * Mark the file failed when its current version could not be read.
     */
    public function failed(?Throwable $exception): void
    {
        $version = ProjectFileVersion::query()->find($this->versionId);
        $file = $version === null ? null : ProjectFile::query()->withoutGlobalScope('stack')->find($version->file_id);

        if ($file === null || $file->current_version_id !== $version->id) {
            return;
        }

        $file->update(['status' => ProjectFileStatus::Failed]);
        app(BroadcastProjectFileChange::class)->handle($file);
    }
}
