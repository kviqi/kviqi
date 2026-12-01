<?php

namespace App\Console\Commands;

use App\Actions\Release\PublishRelease;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('kviqi:publish-release {version : The release, such as 0.2.0, tagged v0.2.0} {--dry-run : Only export the files without the private paths, and say where they are}')]
#[Description('Publish a tagged release to the public kviqi repo, as one clean commit with its changelog as the release notes')]
class PublishReleaseCommand extends Command
{
    public function handle(PublishRelease $publishRelease): int
    {
        try {
            $result = $publishRelease->handle((string) $this->argument('version'), (bool) $this->option('dry-run'));
        } catch (RuntimeException $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $this->line('Left out: '.(implode(', ', $result['removed']) ?: 'nothing'));
        $this->info($result['published'] ? 'Published to '.config('services.kviqi_public.repo').'.' : "Exported to {$result['export']}. Nothing was pushed.");

        return self::SUCCESS;
    }
}
