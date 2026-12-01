<?php

namespace App\Console\Commands;

use App\Actions\ProjectFile\ReReadProjectFile;
use App\Enums\ProjectFileStatus;
use App\Models\ProjectFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('kviqi:reread-unreadable-files')]
#[Description('Read again the project files kviqi couldn\'t read before it read Office files, PDFs and images: those unreadable with no reason')]
class RereadUnreadableFilesCommand extends Command
{
    public function handle(ReReadProjectFile $reReadProjectFile): int
    {
        $queued = 0;

        ProjectFile::query()
            ->withoutGlobalScope('stack')
            ->where('status', ProjectFileStatus::Unreadable)
            ->whereNull('unreadable_reason')
            ->whereNotNull('current_version_id')
            ->chunkById(100, function ($files) use ($reReadProjectFile, &$queued): void {
                foreach ($files as $file) {
                    try {
                        $reReadProjectFile->handle($file);
                        $queued++;
                    } catch (ValidationException) {
                        continue;
                    }
                }
            });

        $this->info("Queued {$queued} files to read again.");

        return self::SUCCESS;
    }
}
