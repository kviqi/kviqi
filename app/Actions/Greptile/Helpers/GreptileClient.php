<?php

namespace App\Actions\Greptile\Helpers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to Greptile's REST API (`services.greptile.url`) with a stack's key and a short timeout.
 * Every failure (a refused key, an unknown repository, an unreachable Greptile) comes back as
 * null, so callers keep what they have.
 */
class GreptileClient
{
    public const int TIMEOUT_SECONDS = 5;

    /** Starting a review can take Greptile longer than reading one. */
    public const int POST_TIMEOUT_SECONDS = 15;

    public const int CONNECT_TIMEOUT_SECONDS = 3;

    /** The HTTP status of the last answer, or null when Greptile could not be reached. */
    public ?int $lastStatus = null;

    /**
     * How Greptile names a GitHub repository in its `remoteUrl` filters.
     */
    public static function remoteUrl(string $owner, string $repo): string
    {
        return "github.com/{$owner}/{$repo}";
    }

    /**
     * GET a path on the Greptile API and return the decoded JSON, or null on any failure.
     *
     * @param  array<string, scalar>  $query
     * @return array<array-key, mixed>|null
     */
    public function get(string $apiKey, string $path, array $query = []): ?array
    {
        return $this->send($apiKey, self::TIMEOUT_SECONDS, fn (PendingRequest $request): Response => $request->get($path, $query));
    }

    /**
     * POST a JSON body to a path on the Greptile API and return the decoded JSON, or null on any failure.
     *
     * @param  array<string, mixed>  $body
     * @return array<array-key, mixed>|null
     */
    public function post(string $apiKey, string $path, array $body): ?array
    {
        return $this->send($apiKey, self::POST_TIMEOUT_SECONDS, fn (PendingRequest $request): Response => $request->post($path, $body));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<array-key, mixed>|null
     */
    private function send(string $apiKey, int $timeoutSeconds, callable $call): ?array
    {
        $this->lastStatus = null;

        try {
            $response = $call(Http::baseUrl(rtrim((string) config('services.greptile.url'), '/'))
                ->withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout($timeoutSeconds));
        } catch (ConnectionException) {
            return null;
        }

        $this->lastStatus = $response->status();

        return $this->decode($response);
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function decode(Response $response): ?array
    {
        if (! $response->successful()) {
            return null;
        }

        $body = $response->json();

        return is_array($body) ? $body : null;
    }
}
