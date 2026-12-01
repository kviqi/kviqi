<?php

namespace App\Actions\AgentQuestion\Data;

use App\Enums\TaskAgentState;
use App\Models\AiTaskAgentState;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an agent is with a task between runs, such as waiting for an answer to its question
 * (`comment_public_id`) from `waiting_for_name`, or planning it with them (the plan in
 * `comment_public_id`, null while it makes its first plan); `waiting_for_you` when that is the viewer.
 */
#[TypeScript]
class TaskAgentStateData extends Data
{
    public function __construct(
        public readonly string $agent_public_id,
        public readonly string $agent_name,
        public readonly ?string $agent_avatar_emoji,
        public readonly TaskAgentState $state,
        public readonly ?string $comment_public_id,
        public readonly ?string $waiting_for_name,
        public readonly bool $waiting_for_you,
        public readonly string $since,
    ) {}

    /**
     * Reads the loaded `agent.user`, `comment` and `waitingFor`.
     */
    public static function fromModel(AiTaskAgentState $state, ?User $viewer): self
    {
        return new self(
            agent_public_id: $state->agent->public_id,
            agent_name: $state->agent->name,
            agent_avatar_emoji: $state->agent->user?->avatar_emoji,
            state: $state->state,
            comment_public_id: $state->comment?->public_id,
            waiting_for_name: $state->waitingFor?->name,
            waiting_for_you: $viewer !== null && (int) $state->waiting_for_user_id === (int) $viewer->id,
            since: $state->updated_at->toIso8601String(),
        );
    }
}
