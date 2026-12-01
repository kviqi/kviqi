<?php

use App\Actions\Changelog\ListChangelog;
use App\Actions\Release\Helpers\RemovePrivatePaths;
use App\Actions\Release\PublishRelease;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * A changelog at a temporary base path, read by `ListChangelog`.
 */
function changelogAt(string $text): void
{
    $base = sys_get_temp_dir().'/kviqi-changelog-'.uniqid();
    File::ensureDirectoryExists($base);
    File::put($base.'/'.ListChangelog::PATH, $text);
    app()->setBasePath($base);
}

describe('the changelog', function (): void {
    it('reads each release, newest first, with its notes', function (): void {
        $base = base_path();
        changelogAt("# Changelog\n\nIntro.\n\n## 0.2.0 - 2026-12-14\n\nSecond.\n\n### Fixed\n\n- A bug.\n\n## 0.1.0 - 2026-12-01\n\nFirst.\n");

        $entries = app(ListChangelog::class)->handle();
        app()->setBasePath($base);

        expect(array_map(fn ($entry) => [$entry->version, $entry->date], $entries))->toBe([['0.2.0', '2026-12-14'], ['0.1.0', '2026-12-01']])
            ->and($entries[0]->body)->toBe("Second.\n\n### Fixed\n\n- A bug.")
            ->and($entries[1]->body)->toBe('First.');
    });

    it('has the release notes of one version, or none', function (): void {
        $base = base_path();
        changelogAt("## 0.1.0 - 2026-12-01\n\nFirst.\n");

        $notes = app(ListChangelog::class)->notesFor('0.1.0');
        $missing = app(ListChangelog::class)->notesFor('9.9.9');
        app()->setBasePath($base);

        expect($notes)->toBe('First.')->and($missing)->toBeNull();
    });

    it('is the real CHANGELOG.md, with at least one release', function (): void {
        expect(app(ListChangelog::class)->handle())->not->toBeEmpty();
    });
});

describe('publishing a release', function (): void {
    it('leaves out the paths .publishignore lists, and nothing else', function (): void {
        $export = sys_get_temp_dir().'/kviqi-export-'.uniqid();
        File::ensureDirectoryExists($export.'/docs/private');
        File::put($export.'/docs/private/plan.md', 'secret');
        File::put($export.'/docs/public.md', 'public');
        File::put($export.'/notes.md', 'secret');
        File::put($export.'/'.RemovePrivatePaths::LIST, "# Private\n.publishignore\ndocs/private/\nnotes.md\n../outside\nmissing.md\n");

        $removed = app(RemovePrivatePaths::class)->handle($export);

        expect($removed)->toBe(['.publishignore', 'docs/private', 'notes.md'])
            ->and(File::exists($export.'/docs/public.md'))->toBeTrue()
            ->and(File::exists($export.'/docs/private'))->toBeFalse()
            ->and(File::exists($export.'/notes.md'))->toBeFalse();
        File::deleteDirectory($export);
    });

    it('refuses a version the changelog has no entry for', function (): void {
        Process::fake();

        expect(fn () => app(PublishRelease::class)->handle('9.9.9'))->toThrow(RuntimeException::class, 'CHANGELOG.md has no entry for 9.9.9');
        Process::assertNothingRan();
    });

    it('pushes one commit and the tag to the public repo, and makes a release with its changelog entry', function (): void {
        $commands = [];
        Process::fake(function (PendingProcess $process) use (&$commands) {
            $commands[] = implode(' ', (array) $process->command);

            return Process::result();
        });
        config(['services.kviqi_public.repo' => 'kviqi/kviqi', 'services.kviqi_public.email' => 'noreply@kviqi.com']);

        $result = app(PublishRelease::class)->handle('0.1.0');

        expect($result['published'])->toBeTrue()
            ->and($commands)->toHaveCount(9)
            ->and($commands[0])->toBe('git rev-parse --verify --quiet v0.1.0^{commit}')
            ->and($commands[2])->toStartWith('gh repo clone kviqi/kviqi')
            ->and($commands[3])->toEndWith('rm -r --quiet --ignore-unmatch .')
            ->and($commands[5])->toContain('user.email=noreply@kviqi.com')->toEndWith('commit --quiet -m kviqi 0.1.0')
            ->and($commands[7])->toEndWith('push origin HEAD:main v0.1.0')
            ->and($commands[8])->toStartWith('gh release create v0.1.0 --repo kviqi/kviqi --title kviqi 0.1.0 --notes The first public release.')
            ->and(File::exists(storage_path('app/publish')) ? File::directories(storage_path('app/publish')) : [])->toBe([]);
    });

    it('signs in to GitHub with the publish token when one is set', function (): void {
        $tokens = [];
        Process::fake(function (PendingProcess $process) use (&$tokens) {
            $tokens[] = $process->environment['GH_TOKEN'] ?? null;

            return Process::result();
        });
        config(['services.kviqi_public.token' => 'github_pat_test']);

        app(PublishRelease::class)->handle('0.1.0');

        expect(array_unique($tokens))->toBe(['github_pat_test']);
    });

    it('only exports the files on a dry run', function (): void {
        Process::fake();

        $result = app(PublishRelease::class)->handle('0.1.0', dryRun: true);

        expect($result['published'])->toBeFalse();
        Process::assertRanTimes(fn (PendingProcess $process): bool => ($process->command[0] ?? null) === 'gh', 0);
        File::deleteDirectory(dirname($result['export']));
    });
});
