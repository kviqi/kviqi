<?php

namespace App\Actions\Release;

use App\Actions\Changelog\ListChangelog;
use App\Actions\Release\Helpers\RemovePrivatePaths;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Publishes a release of this private repo to the public one (`services.kviqi_public.repo`), as
 * one new commit: the files at the release's tag, without the paths `.publishignore` lists, under
 * the release author, with the same tag and a GitHub release whose notes are its changelog entry.
 * The private history, branches and pull requests never leave this repo. It signs in to GitHub
 * with `KVIQI_PUBLIC_TOKEN` when set (the `Publish kviqi` workflow sets it), else as gh is
 * signed in.
 */
class PublishRelease
{
    public function __construct(
        private readonly ListChangelog $listChangelog,
        private readonly RemovePrivatePaths $removePrivatePaths,
    ) {}

    /**
     * @param  bool  $dryRun  only export and clean the files, and say where they are
     * @return array{export: string, removed: list<string>, published: bool}
     *
     * @throws RuntimeException when the release isn't ready, or a step fails
     */
    public function handle(string $version, bool $dryRun = false): array
    {
        $tag = 'v'.$version;
        $notes = $this->listChangelog->notesFor($version)
            ?? throw new RuntimeException("CHANGELOG.md has no entry for {$version}. Write it first.");

        $this->run(['git', 'rev-parse', '--verify', '--quiet', $tag.'^{commit}'], "There is no tag {$tag}. Tag the release first.");

        $work = storage_path('app/publish/'.Str::random(8));
        $export = $work.'/export';
        File::ensureDirectoryExists($export);
        $this->run(['sh', '-c', 'git archive '.escapeshellarg($tag).' | tar -x -C '.escapeshellarg($export)], 'The release could not be exported.');
        $removed = $this->removePrivatePaths->handle($export);

        if ($dryRun) {
            return ['export' => $export, 'removed' => $removed, 'published' => false];
        }

        try {
            $this->push($version, $tag, $notes, $export, $work.'/public');
        } finally {
            File::deleteDirectory($work);
        }

        return ['export' => $export, 'removed' => $removed, 'published' => true];
    }

    /**
     * Replace the public repo's files with the export, as one commit by kviqi, with the tag and
     * a GitHub release.
     *
     * @throws RuntimeException
     */
    private function push(string $version, string $tag, string $notes, string $export, string $public): void
    {
        $repo = (string) config('services.kviqi_public.repo');
        $this->run(['gh', 'repo', 'clone', $repo, $public, '--', '--depth', '1'], "{$repo} could not be cloned.");

        // The push signs in through gh, with the token when one is set (`run()`).
        $git = ['git', '-C', $public, '-c', 'user.name=kviqi', '-c', 'user.email='.config('services.kviqi_public.email'), '-c', 'credential.helper=', '-c', 'credential.helper=!gh auth git-credential'];
        $this->run([...$git, 'rm', '-r', '--quiet', '--ignore-unmatch', '.'], 'The old files could not be removed.');
        File::copyDirectory($export, $public);
        $this->run([...$git, 'add', '--all'], 'The files could not be added.');
        $this->run([...$git, 'commit', '--quiet', '-m', "kviqi {$version}"], 'Nothing changed since the last release, or the commit failed.');
        $this->run([...$git, 'tag', '-a', $tag, '-m', "kviqi {$version}"], "The tag {$tag} could not be made.");
        $this->run([...$git, 'push', 'origin', 'HEAD:main', $tag], "The release could not be pushed to {$repo}.");
        $this->run(['gh', 'release', 'create', $tag, '--repo', $repo, '--title', "kviqi {$version}", '--notes', $notes], 'The GitHub release could not be made.');
    }

    /**
     * @param  list<string>  $command
     *
     * @throws RuntimeException
     */
    private function run(array $command, string $failure): void
    {
        $token = config('services.kviqi_public.token');
        $result = Process::path(base_path())
            ->timeout(300)
            ->env(filled($token) ? ['GH_TOKEN' => $token] : [])
            ->run($command);

        if ($result->failed()) {
            throw new RuntimeException($failure.' '.trim($result->errorOutput()));
        }
    }
}
