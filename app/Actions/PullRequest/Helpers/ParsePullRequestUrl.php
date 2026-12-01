<?php

namespace App\Actions\PullRequest\Helpers;

use Illuminate\Validation\ValidationException;

class ParsePullRequestUrl
{
    /** The repository segment may not be `.` or `..`. */
    public const string PATTERN = '#^https?://(?:www\.)?github\.com/([A-Za-z0-9][A-Za-z0-9-]{0,38})/((?!\.\.?/)[A-Za-z0-9._-]{1,100})/pull/([1-9][0-9]{0,8})(?:[/?\#].*)?$#i';

    /**
     * Split a GitHub pull request URL into its owner, repository and number, with a clean URL.
     *
     * @return array{owner: string, repo: string, number: int, url: string}
     *
     * @throws ValidationException when the URL is not a GitHub pull request
     */
    public function handle(string $url): array
    {
        if (preg_match(self::PATTERN, trim($url), $matches) !== 1) {
            throw ValidationException::withMessages([
                'url' => ['Paste a GitHub pull request link, like https://github.com/owner/repo/pull/123.'],
            ]);
        }

        [, $owner, $repo, $number] = $matches;

        return [
            'owner' => $owner,
            'repo' => $repo,
            'number' => (int) $number,
            'url' => "https://github.com/{$owner}/{$repo}/pull/{$number}",
        ];
    }
}
