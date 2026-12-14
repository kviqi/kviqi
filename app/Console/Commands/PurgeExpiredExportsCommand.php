<?php

namespace App\Console\Commands;

use App\Actions\Export\PurgeExpiredExports;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('kviqi:purge-exports')]
#[Description('Remove the zips and records of expired exports')]
class PurgeExpiredExportsCommand extends Command
{
    public function handle(PurgeExpiredExports $purgeExpiredExports): int
    {
        $this->info("Purged {$purgeExpiredExports->handle()} expired exports.");

        return self::SUCCESS;
    }
}
