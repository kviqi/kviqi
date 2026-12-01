<?php

namespace App\Actions\Agent\Data;

use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AgentData extends Data
{
    /**
     * @param  array<int, string>  $tools
     * @param  bool  $plan_first  assigned to a task, it plans it with the person before it works
     * @param  bool  $can_plan_first  whether `plan_first` applies: a coding agent, except on Cursor Cloud
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ?string $avatar_emoji,
        public readonly AgentKind $kind,
        public readonly ?string $instructions,
        public readonly array $tools,
        public readonly ?string $model,
        public readonly bool $active,
        public readonly bool $plan_first,
        public readonly bool $can_plan_first,
        /** The most one run on an API machine may cost; null for the default. */
        public readonly ?float $run_cost_cap_usd,
        public readonly ?string $owner_name,
        public readonly bool $is_own,
        public readonly bool $is_shared,
        public readonly bool $is_usable,
        public readonly bool $can_edit,
        public readonly bool $can_delete,
        public readonly ?string $runtime_public_id,
        public readonly ?string $runtime_name,
        public readonly bool $runtime_is_online,
        public readonly ?string $tool,
        public readonly float $total_cost_usd,
        public readonly bool $is_working,
    ) {}

    /**
     * Reads the loaded `owner`, `runtime` and `user`, `runs_sum_cost_usd` and `is_working` (`withIsWorking()`).
     */
    public static function fromModel(AiAgent $agent, User $viewer): self
    {
        $runtime = $agent->runtime;

        return new self(
            public_id: $agent->public_id,
            name: $agent->name,
            avatar_emoji: $agent->user?->avatar_emoji,
            kind: $agent->kind,
            instructions: $agent->instructions,
            tools: $agent->tools,
            model: $agent->model,
            active: $agent->active,
            plan_first: $agent->plan_first,
            can_plan_first: $agent->canPlanFirst(),
            run_cost_cap_usd: $agent->run_cost_cap_usd === null ? null : (float) $agent->run_cost_cap_usd,
            owner_name: $agent->owner?->name,
            is_own: (int) $agent->owner_user_id === (int) $viewer->id,
            is_shared: $agent->isShared(),
            is_usable: $agent->isUsableBy($viewer),
            can_edit: $viewer->can('update', $agent),
            can_delete: $viewer->can('delete', $agent),
            runtime_public_id: $runtime?->public_id,
            runtime_name: $runtime?->name,
            runtime_is_online: $runtime?->isOnline() ?? false,
            tool: $agent->tool,
            total_cost_usd: (float) $agent->runs_sum_cost_usd,
            is_working: (bool) $agent->is_working,
        );
    }
}
