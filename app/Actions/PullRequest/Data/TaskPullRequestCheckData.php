<?php

namespace App\Actions\PullRequest\Data;

use App\Enums\PullRequestChecksState;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One CI job or other check on a pull request's newest commit. Its state is `none` when it was
 * skipped.
 */
#[TypeScript]
class TaskPullRequestCheckData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly PullRequestChecksState $state,
        public readonly ?string $url,
    ) {}
}
