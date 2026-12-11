<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The GitHub login a shared agent's run works as: the stack's kviqi GitHub App. `token` is an
 * installation token for the run's repository only, valid for about an hour. The daemon gives it
 * to `git` and `gh` as `GH_TOKEN` for this run, never to the agent's tool, and commits as `name`
 * and `email`, the app's bot. `requested_by` is the person who asked for the run, for the pull
 * request's description, since the bot is its author.
 */
#[TypeScript]
class RunGitHubData extends Data
{
    public function __construct(
        public readonly string $token,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $requested_by,
    ) {}
}
