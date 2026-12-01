<?php

namespace App\Actions\CursorCloud\Helpers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cursor's Cloud Agents API (v1), with someone's own Cursor API key. Every call comes back as the
 * decoded JSON, or null when Cursor couldn't be reached or refused, with `lastError` saying why.
 */
class CursorCloudClient
{
    public const string API_URL = 'https://api.cursor.com';

    /** How long starting an agent may take. */
    public const int TIMEOUT_SECONDS = 20;

    /** How long a look at a run, or cancelling it, may take: the next look tries again. */
    public const int QUICK_TIMEOUT_SECONDS = 8;

    public const int CONNECT_TIMEOUT_SECONDS = 5;

    /** What Cursor said when the last call failed, or null. */
    public ?string $lastError = null;

    /**
     * Who the key belongs to: `apiKeyName`, and for a user's key `userEmail` and names.
     *
     * @return array<array-key, mixed>|null
     */
    public function me(string $key): ?array
    {
        return $this->call(fn (PendingRequest $request): Response => $request->get('/v1/me'), $key);
    }

    /**
     * Start a cloud agent: `agent` with its `id` and `url`, and its first `run`.
     *
     * @param  array<string, mixed>  $body
     * @return array<array-key, mixed>|null
     */
    public function startAgent(string $key, array $body): ?array
    {
        return $this->call(fn (PendingRequest $request): Response => $request->post('/v1/agents', $body), $key);
    }

    /**
     * A run's `status`, and once it ends its `result` text and `git.branches`.
     *
     * @return array<array-key, mixed>|null
     */
    public function run(string $key, string $agentId, string $runId): ?array
    {
        return $this->call(fn (PendingRequest $request): Response => $request->get("/v1/agents/{$agentId}/runs/{$runId}"), $key, self::QUICK_TIMEOUT_SECONDS);
    }

    /**
     * @return array<array-key, mixed>|null
     */
    public function cancelRun(string $key, string $agentId, string $runId): ?array
    {
        return $this->call(fn (PendingRequest $request): Response => $request->post("/v1/agents/{$agentId}/runs/{$runId}/cancel"), $key, self::QUICK_TIMEOUT_SECONDS);
    }

    /**
     * @param  callable(PendingRequest): Response  $send
     * @return array<array-key, mixed>|null
     */
    private function call(callable $send, string $key, int $timeout = self::TIMEOUT_SECONDS): ?array
    {
        $this->lastError = null;

        try {
            $response = $send(Http::baseUrl(self::API_URL)
                ->withBasicAuth($key, '')
                ->acceptJson()
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout($timeout));
        } catch (ConnectionException) {
            $this->lastError = "Couldn't reach Cursor.";

            return null;
        }

        if (! $response->successful()) {
            $message = $response->json('error.message');
            $this->lastError = is_string($message) ? $message : "Cursor answered {$response->status()}.";

            return null;
        }

        $body = $response->json();

        return is_array($body) ? $body : [];
    }
}
