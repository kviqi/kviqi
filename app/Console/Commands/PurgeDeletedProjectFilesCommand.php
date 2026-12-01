<?php

namespace App\Console\Commands;

use App\Actions\ProjectFile\PurgeDeletedProjectFiles;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('kviqi:purge-project-files')]
#[Description('Remove the bytes of project files deleted more than files.purge_after_days ago')]
class PurgeDeletedProjectFilesCommand extends Command
{
    public function handle(PurgeDeletedProjectFiles $purgeDeletedProjectFiles): int
    {
        $this->info("Purged {$purgeDeletedProjectFiles->handle()} deleted files.");

        return self::SUCCESS;
    }
}
