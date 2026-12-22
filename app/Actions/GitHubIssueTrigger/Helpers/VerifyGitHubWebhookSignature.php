<?php

namespace App\Actions\GitHubIssueTrigger\Helpers;

class VerifyGitHubWebhookSignature
{
    /**
     * Verify GitHub's `X-Hub-Signature-256` header (`sha256=<hex>`) against the raw request body
     * and the repository's webhook secret using constant-time comparison.
     */
    public function handle(string $rawBody, ?string $signatureHeader, ?string $secret): bool
    {
        if (! is_string($secret) || $secret === '' || ! is_string($signatureHeader) || ! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signatureHeader);
    }
}
