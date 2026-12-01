<?php

namespace App\Console\Commands;

use App\Actions\ApiRuntime\StartDueApiWork;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('kviqi:start-due-api-work')]
#[Description('Start the due follow-ups and routines of agents on API machines, which never sync')]
class StartDueApiWorkCommand extends Command
{
    public function handle(StartDueApiWork $startDueApiWork): int
    {
        $this->info("Queued {$startDueApiWork->handle()} runs.");

        return self::SUCCESS;
    }
}
