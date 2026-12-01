<?php

namespace App\Console\Commands;

use App\Actions\RustTypes\GenerateRustTypes;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

#[Signature('kviqi:rust-types {--check : Fail when the generated file is out of date instead of writing it}')]
#[Description('Generate Rust serde types from the Data classes and enums that typescript:transform exports')]
class GenerateRustTypesCommand extends Command
{
    public const string OUTPUT_PATH = 'crates/kviqi-api/src/generated.rs';

    public function handle(GenerateRustTypes $generateRustTypes, Filesystem $filesystem): int
    {
        $path = base_path(self::OUTPUT_PATH);
        $contents = $generateRustTypes->handle();

        if ($this->option('check')) {
            if (! $filesystem->exists($path) || $filesystem->get($path) !== $contents) {
                $this->components->error(self::OUTPUT_PATH.' is out of date. Run php artisan kviqi:rust-types and commit the result.');

                return self::FAILURE;
            }

            $this->components->info(self::OUTPUT_PATH.' is up to date.');

            return self::SUCCESS;
        }

        $filesystem->ensureDirectoryExists(dirname($path));
        $filesystem->put($path, $contents);

        $this->components->info('Wrote '.self::OUTPUT_PATH.'.');

        return self::SUCCESS;
    }
}
