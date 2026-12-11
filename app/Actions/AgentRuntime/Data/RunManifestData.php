<?php

namespace App\Actions\AgentRuntime\Data;

use App\Models\AiRun;
use App\Models\AiRunAttempt;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Everything a daemon receives when it claims a run. This server always sends
 * `gateway` and `skills`; they are nullable so a newer runtime still accepts an
 * older server. `github` is only there for a shared agent's run on a repository
 * when the stack has a kviqi GitHub App.
 */
#[TypeScript]
class RunManifestData extends Data
{
    /**
     * @param  array<string, mixed>  $agent
     * @param  array<string, mixed>|null  $context
     * @param  array<int, RunSkillData>|null  $skills  the agent's skills from kviqi, by name
     */
    public function __construct(
        public readonly string $run,
        public readonly string $attempt,
        public readonly string $prompt,
        public readonly array $agent,
        public readonly ?array $context,
        public readonly ?RunGatewayData $gateway,
        #[DataCollectionOf(RunSkillData::class)]
        public readonly ?array $skills = null,
        public readonly ?RunGitHubData $github = null,
    ) {}

    /**
     * @param  list<RunSkillData>  $skills
     */
    public static function fromModels(AiRun $run, AiRunAttempt $attempt, RunGatewayData $gateway, array $skills, ?RunGitHubData $github = null): self
    {
        return new self(
            run: $run->public_id,
            attempt: $attempt->public_id,
            prompt: $run->prompt,
            agent: $run->agent_snapshot,
            context: $run->context_snapshot,
            gateway: $gateway,
            skills: $skills,
            github: $github,
        );
    }
}
