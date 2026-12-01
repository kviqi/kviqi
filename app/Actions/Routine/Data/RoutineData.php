<?php

namespace App\Actions\Routine\Data;

use App\Enums\AgentRunStatus;
use App\Enums\RoutineStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A routine as a viewer sees it. `scope` is null when it has none, or the viewer can't see it.
 * `delivery_target_name` names the chat or task the answer goes to, when the viewer can see it.
 * `inbox_conversation_public_id` is the owner's conversation with the agent, for an inbox routine
 * seen by its owner once that conversation exists.
 * `can_edit` is for the owner, who changes, runs and resumes it; `can_manage` also lets a stack
 * admin pause or delete it. `created_by` is the agent run that proposed it, for its owner only.
 */
#[TypeScript]
class RoutineData extends Data
{
    /**
     * @param  list<string>  $skill_names
     * @param  list<string>|null  $allowed_recipients  who `send_email` may write to; null for anyone
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly string $instructions,
        public readonly RoutineStatus $status,
        public readonly ?string $paused_reason,
        public readonly RoutineAgentData $agent,
        public readonly ?string $owner_name,
        public readonly bool $is_own,
        public readonly ?RoutineScopeData $scope,
        public readonly RoutineScheduleData $schedule,
        public readonly string $schedule_description,
        public readonly array $skill_names,
        public readonly RoutinePermissionsData $permissions,
        public readonly ?array $allowed_recipients,
        public readonly RoutineDeliveryData $delivery,
        public readonly ?string $delivery_target_name,
        public readonly ?string $inbox_conversation_public_id,
        public readonly ?string $next_run_at,
        public readonly ?string $last_run_at,
        public readonly ?AgentRunStatus $last_run_status,
        public readonly int $failure_count,
        public readonly bool $can_edit,
        public readonly bool $can_manage,
        public readonly string $created_at,
        public readonly ?RoutineCreatorData $created_by = null,
    ) {}
}
