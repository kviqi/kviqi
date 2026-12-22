<?php

namespace App\Actions\GitHubIssueTrigger\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Returned once when a repository's GitHub webhook secret is generated or rotated.
 */
#[TypeScript]
class RepositoryWebhookSecretData extends Data
{
    public function __construct(
        public readonly string $repository_public_id,
        public readonly string $repository_name,
        public readonly string $webhook_url,
        public readonly string $webhook_secret,
    ) {}
}
