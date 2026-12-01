<?php

namespace App\Actions\Agent\Data;

use App\Models\AiAgent;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent in the assignee picker, as a `TaskAssigneeData`, with whether it plans a task with
 * you before it works (`plan_first`, the picker's default) and whether that applies at all
 * (`can_plan_first`).
 */
#[TypeScript]
class AssignableAgentData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly bool $is_agent,
        public readonly ?string $avatar_emoji,
        public readonly bool $plan_first,
        public readonly bool $can_plan_first,
    ) {}

    /**
     * Reads the loaded `user` and `runtime`.
     */
    public static function fromModel(AiAgent $agent): self
    {
        return new self(
            name: $agent->user->name,
            email: $agent->user->email,
            is_agent: true,
            avatar_emoji: $agent->user->avatar_emoji,
            plan_first: $agent->plan_first,
            can_plan_first: $agent->canPlanFirst(),
        );
    }
}
