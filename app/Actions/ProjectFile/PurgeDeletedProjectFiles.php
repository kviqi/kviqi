<?php

namespace App\Actions\ProjectFile;

use App\Models\ProjectFile;
use App\Models\ProjectFileVersion;
use Illuminate\Support\Facades\Storage;

class PurgeDeletedProjectFiles
{
    /**
     * Remove the bytes and rows of files deleted more than `files.purge_after_days` ago.
     * Returns how many files went.
     */
    public function handle(): int
    {
        $purged = 0;

        ProjectFile::query()
            ->withoutGlobalScope('stack')
            ->onlyTrashed()
            ->where('deleted_at', '<', now()->subDays((int) config('files.purge_after_days')))
            ->chunkById(100, function ($files) use (&$purged): void {
                foreach ($files as $file) {
                    ProjectFileVersion::query()->where('file_id', $file->id)->get()
                        ->each(fn (ProjectFileVersion $version) => Storage::disk($version->disk)->delete($version->path));

                    $file->forceDelete();
                    $purged++;
                }
            });

        return $purged;
    }
}
