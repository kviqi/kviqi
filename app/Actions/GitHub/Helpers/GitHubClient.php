<?php

namespace App\Actions\GitHub\Helpers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to the GitHub REST API with a short timeout, with a token or, for public data only,
 * without one. Every failure (a refused token, a missing pull request, an unreachable GitHub)
 * comes back as null, so callers fall back to "status unavailable".
 */
class GitHubClient
{
    public const string API_URL = 'https://api.github.com';

    public const int TIMEOUT_SECONDS = 5;

    public const int CONNECT_TIMEOUT_SECONDS = 3;

    /**
     * GET a path on the GitHub API and return the decoded JSON, or null on any failure.
     *
     * @param  array<string, scalar>  $query
     * @return array<array-key, mixed>|null
     */
    public function get(?string $token, string $path, array $query = []): ?array
    {
        try {
            $response = $this->configure(Http::createPendingRequest(), $token)->get($path, $query);
        } catch (ConnectionException) {
            return null;
        }

        return $this->decode($response);
    }

    /**
     * POST a JSON body to a path on the GitHub API and return the decoded JSON, or null on any failure.
     *
     * @param  array<string, mixed>  $body
     * @return array<array-key, mixed>|null
     */
    public function post(?string $token, string $path, array $body = []): ?array
    {
        try {
            $response = $this->configure(Http::createPendingRequest(), $token)->post($path, (object) $body);
        } catch (ConnectionException) {
            return null;
        }

        return $this->decode($response);
    }

    /**
     * GET several paths at once. Each result is the decoded JSON, or null when that request failed.
     *
     * @param  array<string, array{path: string, query?: array<string, scalar>}>  $requests
     * @return array<string, array<array-key, mixed>|null>
     */
    public function getMany(?string $token, array $requests): array
    {
        $responses = Http::pool(function (Pool $pool) use ($requests, $token): array {
            $pending = [];

            foreach ($requests as $key => $request) {
                $pending[] = $this->configure($pool->as($key), $token)->get($request['path'], $request['query'] ?? []);
            }

            return $pending;
        });

        $results = [];

        foreach (array_keys($requests) as $key) {
            $results[$key] = $this->decode($responses[$key] ?? null);
        }

        return $results;
    }

    private function configure(PendingRequest $request, ?string $token): PendingRequest
    {
        return $request
            ->baseUrl(self::API_URL)
            ->when($token, fn (PendingRequest $authed, string $token) => $authed->withToken($token))
            ->accept('application/vnd.github+json')
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
            ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
            ->timeout(self::TIMEOUT_SECONDS);
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function decode(mixed $response): ?array
    {
        if (! $response instanceof Response || ! $response->successful()) {
            return null;
        }

        $body = $response->json();

        return is_array($body) ? $body : null;
    }
}
