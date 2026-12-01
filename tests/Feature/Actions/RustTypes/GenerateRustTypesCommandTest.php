<?php

use App\Console\Commands\GenerateRustTypesCommand;
use Illuminate\Filesystem\Filesystem;

describe('kviqi:rust-types --check', function (): void {
    it('succeeds when generated.rs is up to date', function (): void {
        $this->artisan('kviqi:rust-types', ['--check' => true])
            ->expectsOutputToContain(GenerateRustTypesCommand::OUTPUT_PATH.' is up to date.')
            ->assertSuccessful();
    });

    it('fails and names the file when generated.rs is stale', function (): void {
        $outputPath = base_path(GenerateRustTypesCommand::OUTPUT_PATH);

        $this->instance(Filesystem::class, new class($outputPath) extends Filesystem
        {
            public function __construct(private readonly string $outputPath) {}

            public function get($path, $lock = false)
            {
                return $path === $this->outputPath ? "// stale\n" : parent::get($path, $lock);
            }

            public function put($path, $contents, $lock = false)
            {
                throw new LogicException('--check must not write files.');
            }
        });

        $this->artisan('kviqi:rust-types', ['--check' => true])
            ->expectsOutputToContain(GenerateRustTypesCommand::OUTPUT_PATH.' is out of date.')
            ->assertFailed();
    });
});
