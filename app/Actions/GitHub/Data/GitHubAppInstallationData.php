<?php

namespace App\Actions\GitHub\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account the stack's GitHub App is installed on. `repository_selection` is `all` or `selected`.
 */
#[TypeScript]
class GitHubAppInstallationData extends Data
{
    public function __construct(
        public readonly string $account,
        public readonly string $repository_selection,
        public readonly ?string $html_url,
    ) {}
}
