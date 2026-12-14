<?php

namespace App\Actions\Export\Helpers;

use App\Enums\ExportStatus;
use App\Jobs\BuildExportJob;
use App\Models\StackExport;
use Illuminate\Database\Eloquent\Builder;

/**
 * Marks exports failed that will never finish: one building longer than any job may run (its
 * worker died), or one queued so long no worker can be picking it up (the job was lost). Run
 * before showing exports and before starting one, so a lost job never blocks the next export.
 */
class FailStuckExports
{
    /**
     * @param  Builder<StackExport>  $exports  the exports to check, already limited to a stack and scope
     */
    public function handle(Builder $exports): void
    {
        $failed = ['status' => ExportStatus::Failed, 'finished_at' => now(), 'expires_at' => now()->addDays(BuildExportJob::KEEP_DAYS)];

        (clone $exports)
            ->where('status', ExportStatus::Building)
            ->where('updated_at', '<', now()->subSeconds(BuildExportJob::RETRY_AFTER_SECONDS))
            ->update([...$failed, 'error' => 'Building the export stopped before it finished.']);

        (clone $exports)
            ->where('status', ExportStatus::Queued)
            ->where('created_at', '<', now()->subSeconds(BuildExportJob::STALE_QUEUED_SECONDS))
            ->update([...$failed, 'error' => 'The export never started. The server may have no queue worker running.']);
    }
}
