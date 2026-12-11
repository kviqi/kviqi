<?php

namespace App\Actions\GitHub\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The form the browser posts to GitHub to make the app: `manifest` goes in a `manifest` field,
 * to `url`, which carries the `state` GitHub sends back.
 */
#[TypeScript]
class GitHubAppManifestData extends Data
{
    public function __construct(
        public readonly string $url,
        public readonly string $manifest,
    ) {}
}
