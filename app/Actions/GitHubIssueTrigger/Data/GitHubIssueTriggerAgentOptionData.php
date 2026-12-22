<?php

namespace App\Actions\GitHubIssueTrigger\Data;

use App\Enums\AgentKind;
use App\Models\AiAgent;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubIssueTriggerAgentOptionData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ?string $avatar_emoji,
        public readonly AgentKind $kind,
    ) {}

    public static function fromModel(AiAgent $agent): self
    {
        $agent->loadMissing('user');

        return new self(
            public_id: $agent->public_id,
            name: $agent->name,
            avatar_emoji: $agent->user?->avatar_emoji,
            kind: $agent->kind,
        );
    }
}
