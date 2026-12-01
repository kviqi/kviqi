<?php

namespace App\Actions\GitHub;

use App\Actions\GitHub\Data\GitHubRepositoryData;
use App\Actions\GitHub\Helpers\GitHubClient;
use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class ListGitHubRepositories
{
    public const int PER_PAGE = 100;

    public const int MAX_PAGES = 3;

    public const int CACHE_SECONDS = 600;

    public function __construct(
        private readonly StackGitHubToken $stackGitHubToken,
        private readonly GitHubClient $gitHubClient,
    ) {}

    /**
     * The unarchived repositories the stack's GitHub token can read, sorted by name. Empty when the
     * stack has no token or GitHub fails. A successful answer is cached for the token, so a new or
     * cleared token never sees another token's list.
     *
     * @return list<GitHubRepositoryData>
     */
    public function handle(User $actor): array
    {
        $token = $this->stackGitHubToken->forStack((int) $actor->stack_id);

        if ($token === null) {
            return [];
        }

        $key = "github-repositories:{$actor->stack_id}:".hash('sha256', $token);
        $rows = Cache::get($key);

        if (! is_array($rows)) {
            $rows = $this->fetch($token);

            if ($rows === null) {
                return [];
            }

            Cache::put($key, $rows, self::CACHE_SECONDS);
        }

        return array_values(array_map(fn (array $row): GitHubRepositoryData => new GitHubRepositoryData(...$row), $rows));
    }

    /**
     * Read up to MAX_PAGES pages of /user/repos: the first alone, the rest together when it is full.
     * Rows are checked, trimmed to the fields kept and sorted by name. Null when any page fails.
     *
     * @return list<array{name: string, default_branch: string, private: bool}>|null
     */
    private function fetch(string $token): ?array
    {
        $first = $this->gitHubClient->get($token, '/user/repos', $this->pageQuery(1));

        if ($first === null) {
            return null;
        }

        $pages = [$first];

        if (count($first) >= self::PER_PAGE) {
            $requests = [];

            for ($page = 2; $page <= self::MAX_PAGES; $page++) {
                $requests["page{$page}"] = ['path' => '/user/repos', 'query' => $this->pageQuery($page)];
            }

            foreach ($this->gitHubClient->getMany($token, $requests) as $repositories) {
                if ($repositories === null) {
                    return null;
                }

                $pages[] = $repositories;
            }
        }

        $rows = [];

        foreach (array_merge(...$pages) as $repository) {
            $name = is_array($repository) ? ($repository['full_name'] ?? null) : null;
            $defaultBranch = is_array($repository) ? ($repository['default_branch'] ?? null) : null;

            if (! is_string($name) || $name === '' || ! is_string($defaultBranch) || $defaultBranch === ''
                || ($repository['archived'] ?? false) === true) {
                continue;
            }

            $rows[] = ['name' => $name, 'default_branch' => $defaultBranch, 'private' => ($repository['private'] ?? false) === true];
        }

        usort($rows, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $rows;
    }

    /**
     * @return array<string, scalar>
     */
    private function pageQuery(int $page): array
    {
        return ['per_page' => self::PER_PAGE, 'sort' => 'full_name', 'page' => $page];
    }
}
