<?php

namespace App\Actions\AgentApproval\Data;

use App\Actions\Routine\Data\RoutinePermissionsData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A routine an agent proposes, in words for its approval card, as it was when proposed:
 * approving makes it with the person as owner. `emails_anyone` is true when it may email with
 * no allowed recipients, which the card warns about, like any Do it action.
 */
#[TypeScript]
class ProposedRoutineData extends Data
{
    /**
     * @param  list<string>  $skill_names
     * @param  list<string>|null  $allowed_recipients
     */
    public function __construct(
        public readonly string $name,
        public readonly string $agent_name,
        public readonly string $schedule_description,
        public readonly string $timezone,
        public readonly ?string $scope_name,
        public readonly string $instructions,
        public readonly array $skill_names,
        public readonly RoutinePermissionsData $permissions,
        public readonly string $delivery_description,
        public readonly ?array $allowed_recipients,
        public readonly bool $emails_anyone,
    ) {}

    /**
     * @param  array<string, mixed>  $summary  as `RoutineProposal` stores it
     */
    public static function fromStored(array $summary): self
    {
        return new self(
            name: (string) ($summary['name'] ?? ''),
            agent_name: (string) ($summary['agent_name'] ?? ''),
            schedule_description: (string) ($summary['schedule_description'] ?? ''),
            timezone: (string) ($summary['timezone'] ?? ''),
            scope_name: isset($summary['scope_name']) ? (string) $summary['scope_name'] : null,
            instructions: (string) ($summary['instructions'] ?? ''),
            skill_names: array_values(array_map('strval', (array) ($summary['skill_names'] ?? []))),
            permissions: RoutinePermissionsData::fromStored((array) ($summary['permissions'] ?? [])),
            delivery_description: (string) ($summary['delivery_description'] ?? ''),
            allowed_recipients: isset($summary['allowed_recipients']) ? array_values(array_map('strval', (array) $summary['allowed_recipients'])) : null,
            emails_anyone: (bool) ($summary['emails_anyone'] ?? false),
        );
    }
}
