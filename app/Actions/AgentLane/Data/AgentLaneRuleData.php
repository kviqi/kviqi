<?php

namespace App\Actions\AgentLane\Data;

use App\Enums\AgentKind;
use App\Models\AgentLaneRule;
use App\Models\AiAgent;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How one agent works a project's board. Each lane is a status key in the project's set, or null.
 */
#[TypeScript]
class AgentLaneRuleData extends Data
{
    /**
     * @param  bool  $is_default  the agent has no rule of its own here, so this is what it does without one
     */
    public function __construct(
        public readonly string $agent_public_id,
        public readonly string $agent_name,
        public readonly ?string $agent_avatar_emoji,
        public readonly AgentKind $agent_kind,
        public readonly ?string $listen_status_key,
        public readonly bool $only_when_assigned,
        public readonly ?string $start_status_key,
        public readonly ?string $done_status_key,
        public readonly ?string $changes_status_key,
        public readonly ?string $waiting_status_key,
        public readonly bool $is_default,
    ) {}

    /**
     * A lane whose key is not in `$laneKeys`, the keys of the project's set, reads as none, the
     * way agents treat it, such as one chosen before the project changed its status set.
     *
     * @param  Collection<int, string>  $laneKeys
     */
    public static function fromModels(AiAgent $agent, AgentLaneRule $rule, Collection $laneKeys): self
    {
        $lane = fn (?string $key): ?string => $laneKeys->contains($key) ? $key : null;

        return new self(
            agent_public_id: $agent->public_id,
            agent_name: $agent->name,
            agent_avatar_emoji: $agent->user?->avatar_emoji,
            agent_kind: $agent->kind,
            listen_status_key: $lane($rule->listen_status_key),
            only_when_assigned: $rule->only_when_assigned,
            start_status_key: $lane($rule->start_status_key),
            done_status_key: $lane($rule->done_status_key),
            changes_status_key: $lane($rule->changes_status_key),
            waiting_status_key: $lane($rule->waiting_status_key),
            is_default: ! $rule->exists,
        );
    }
}
