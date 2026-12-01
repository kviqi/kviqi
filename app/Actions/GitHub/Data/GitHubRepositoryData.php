<?php

namespace App\Actions\GitHub\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository the stack's GitHub token can read, offered when adding a repository.
 */
#[TypeScript]
class GitHubRepositoryData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $default_branch,
        public readonly bool $private,
    ) {}
}
