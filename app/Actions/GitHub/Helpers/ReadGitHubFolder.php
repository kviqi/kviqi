<?php

namespace App\Actions\GitHub\Helpers;

/**
 * Reads files from a repository on GitHub at a ref (a branch, tag, commit or `HEAD` for the default
 * branch): the paths in it, or the text files under one folder within limits. Links, binary files
 * and files over the limits are left out and named. Every failure comes back as null.
 */
class ReadGitHubFolder
{
    public function __construct(
        private readonly GitHubClient $gitHub,
    ) {}

    /**
     * Every file's path in the repository at `$ref`.
     *
     * @return list<string>|null
     */
    public function paths(?string $token, string $repository, string $ref): ?array
    {
        $blobs = $this->blobs($token, $repository, $ref);

        return $blobs === null ? null : array_column($blobs, 'path');
    }

    /**
     * The text files under `$folder` ('' for the root), by path within it: the `$required` ones
     * first, then others up to `$maxFiles` in all, each at most `$maxBytes`. Null when the folder
     * can't be read.
     *
     * @param  list<string>  $required
     * @return array{files: array<string, string>, skipped: list<string>}|null
     */
    public function read(?string $token, string $repository, string $ref, string $folder, int $maxFiles, int $maxBytes, array $required = []): ?array
    {
        $blobs = $this->blobs($token, $repository, $folder === '' ? $ref : "{$ref}:{$folder}");
        if ($blobs === null) {
            return null;
        }

        usort($blobs, fn (array $a, array $b): int => (int) ! in_array($a['path'], $required, true) <=> (int) ! in_array($b['path'], $required, true));
        $wanted = [];
        $skipped = [];
        foreach ($blobs as $blob) {
            $isWanted = $blob['mode'] !== '120000' && $blob['size'] <= $maxBytes && count($wanted) < $maxFiles;
            $isWanted ? $wanted[$blob['path']] = ['path' => "/repos/{$repository}/git/blobs/{$blob['sha']}"] : $skipped[] = $blob['path'];
        }

        $files = [];
        foreach ($this->gitHub->getMany($token, $wanted) as $path => $content) {
            $text = $this->text($content);
            if ($text === null) {
                $skipped[] = $path;
            } else {
                $files[$path] = $text;
            }
        }

        return ['files' => $files, 'skipped' => $skipped];
    }

    /**
     * The files of the tree `$treeish` names, with their paths within it.
     *
     * @return list<array{path: string, mode: string, sha: string, size: int}>|null
     */
    private function blobs(?string $token, string $repository, string $treeish): ?array
    {
        $tree = $this->gitHub->get($token, "/repos/{$repository}/git/trees/{$treeish}", ['recursive' => 1])['tree'] ?? null;
        if (! is_array($tree)) {
            return null;
        }

        $blobs = [];
        foreach ($tree as $entry) {
            if (is_array($entry) && ($entry['type'] ?? null) === 'blob' && is_string($entry['path'] ?? null) && is_string($entry['sha'] ?? null)) {
                $blobs[] = ['path' => $entry['path'], 'mode' => (string) ($entry['mode'] ?? ''), 'sha' => $entry['sha'], 'size' => (int) ($entry['size'] ?? 0)];
            }
        }

        return $blobs;
    }

    /**
     * A blob's text, or null when it couldn't be read or isn't text.
     *
     * @param  array<array-key, mixed>|null  $blob
     */
    private function text(?array $blob): ?string
    {
        $text = is_string($blob['content'] ?? null) ? base64_decode($blob['content'], true) : false;

        return is_string($text) && mb_check_encoding($text, 'UTF-8') && ! str_contains($text, "\0") ? $text : null;
    }
}
