<?php

namespace App\Actions\Export;

use App\Actions\Export\Helpers\BuildExportArchive;
use App\Enums\ExportStatus;
use App\Jobs\BuildExportJob;
use App\Models\StackExport;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredExports
{
    /**
     * Remove the zips and rows of exports past `expires_at`, ready or failed, in one stack or all
     * of them, and at once those whose person's account was deleted, since nobody can download
     * them. Run for all stacks, it also clears abandoned work dirs. Returns how many went.
     */
    public function handle(?int $stackId = null): int
    {
        $purged = 0;

        StackExport::query()
            ->withoutGlobalScope('stack')
            ->when($stackId !== null, fn ($query) => $query->where('stack_id', $stackId))
            ->where(fn ($query) => $query
                ->where('expires_at', '<', now())
                ->orWhere(fn ($orphaned) => $orphaned
                    ->whereNull('user_id')
                    ->whereIn('status', [ExportStatus::Ready, ExportStatus::Failed])))
            ->chunkById(100, function ($exports) use (&$purged): void {
                foreach ($exports as $export) {
                    if ($export->disk !== null && $export->path !== null) {
                        Storage::disk($export->disk)->delete($export->path);
                    }

                    $export->delete();
                    $purged++;
                }
            });

        if ($stackId === null) {
            $this->purgeAbandonedWorkDirs();
        }

        return $purged;
    }

    /**
     * Remove the work dirs of builds killed before they could clean up after themselves (a job
     * stopped at its timeout skips its `finally`). A dir older than any build may run is abandoned.
     */
    private function purgeAbandonedWorkDirs(): void
    {
        $cutoff = now()->subSeconds(BuildExportJob::RETRY_AFTER_SECONDS)->getTimestamp();

        foreach (File::glob(sys_get_temp_dir().'/'.BuildExportArchive::WORK_DIR_PREFIX.'*', GLOB_ONLYDIR) as $dir) {
            if (File::lastModified($dir) < $cutoff) {
                File::deleteDirectory($dir);
            }
        }
    }
}
