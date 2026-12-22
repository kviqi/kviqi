<?php

namespace App\Actions\Greptile\Helpers;

use App\Models\TaskPullRequest;
use Illuminate\Support\Facades\Cache;

class StartGreptileReview
{
    /** A pull request can be sent to Greptile once every ten minutes per stack, so neither a person, an agent nor a lane can loop on it. */
    public const int COOLDOWN_SECONDS = 600;

    /** A repository's id in Greptile does not change, so it is looked up once a day per stack. */
    public const int REPOSITORY_ID_CACHE_SECONDS = 86400;

    /** Greptile refuses a review with instructions of more than 2,000 characters. Cut by bytes, which are never fewer. */
    public const int MAX_INSTRUCTIONS_BYTES = 2000;

    public function __construct(
        private readonly GreptileClient $greptileClient,
    ) {}

    /**
     * Take the pull request's turn with Greptile: false when it was sent to Greptile in the last
     * `COOLDOWN_SECONDS`. Call it right before `handle()`.
     */
    public function claimTurn(int $stackId, TaskPullRequest $pullRequest): bool
    {
        return Cache::add($this->turnKey($stackId, $pullRequest), true, self::COOLDOWN_SECONDS);
    }

    /**
     * Find the repository's id in Greptile, then start a review of the pull request that Greptile
     * posts on it, following `$instructions` besides its own settings. Returns Greptile's new
     * Review, or null when either call fails, which gives the pull request its turn back.
     *
     * @return array<array-key, mixed>|null
     */
    public function handle(string $apiKey, int $stackId, TaskPullRequest $pullRequest, string $instructions = ''): ?array
    {
        $instructions = mb_strcut(trim($instructions), 0, self::MAX_INSTRUCTIONS_BYTES);
        $repositoryId = $this->repositoryId($apiKey, $stackId, $pullRequest->owner, $pullRequest->repo);
        $review = $repositoryId === null ? null : $this->greptileClient->post($apiKey, '/v1/code-reviews', [
            'changeType' => 'MERGE_REQUEST',
            'repositoryId' => $repositoryId,
            'mergeRequestKey' => (string) $pullRequest->number,
            'post' => true,
            ...($instructions === '' ? [] : ['instructions' => $instructions]),
        ]);

        if ($review === null) {
            Cache::forget($this->turnKey($stackId, $pullRequest));
        }

        return $review;
    }

    private function turnKey(int $stackId, TaskPullRequest $pullRequest): string
    {
        return $pullRequest->stackCacheKey('greptile-review-request', $stackId);
    }

    /**
     * The repository's id in Greptile, or null when Greptile does not know it. Only a found id is cached.
     */
    private function repositoryId(string $apiKey, int $stackId, string $owner, string $repo): ?string
    {
        $cacheKey = 'greptile-repository-id:'.$stackId.':'.mb_strtolower("{$owner}/{$repo}");
        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached;
        }

        $repositories = $this->greptileClient->get($apiKey, '/v1/repositories', [
            'remoteUrl' => GreptileClient::remoteUrl($owner, $repo),
            'pageSize' => 1,
        ]);
        $repositoryId = $repositories['items'][0]['id'] ?? null;

        if ((! is_int($repositoryId) && ! is_string($repositoryId)) || $repositoryId === '') {
            return null;
        }

        Cache::put($cacheKey, (string) $repositoryId, self::REPOSITORY_ID_CACHE_SECONDS);

        return (string) $repositoryId;
    }
}
