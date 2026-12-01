<?php

namespace App\Actions\AgentApproval\Data;

use App\Enums\RoutineChangeProposal;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A change an agent proposes to one of the person's routines: pausing, resuming or deleting
 * it, or an update, with each changed setting from → to in words. `emails_anyone` is true when
 * the routine would then email anyone straight away (Email Do it, no allowed recipients).
 */
#[TypeScript]
class ProposedRoutineChangeData extends Data
{
    /**
     * @param  array<int, ProposedRoutineFieldChangeData>  $changes
     */
    public function __construct(
        public readonly string $routine_public_id,
        public readonly string $routine_name,
        public readonly RoutineChangeProposal $kind,
        #[DataCollectionOf(ProposedRoutineFieldChangeData::class)]
        public readonly array $changes,
        public readonly bool $emails_anyone = false,
    ) {}

    /**
     * @param  array<string, mixed>  $action  as `RoutineProposal::forChange()` stores it
     */
    public static function fromStored(array $action): self
    {
        return new self(
            routine_public_id: (string) ($action['routine']['public_id'] ?? ''),
            routine_name: (string) ($action['routine']['name'] ?? ''),
            kind: RoutineChangeProposal::tryFrom((string) ($action['change'] ?? '')) ?? RoutineChangeProposal::Update,
            changes: array_values(array_map(
                fn (array $change): ProposedRoutineFieldChangeData => new ProposedRoutineFieldChangeData(
                    field: (string) ($change['field'] ?? ''),
                    from: (string) ($change['from'] ?? ''),
                    to: (string) ($change['to'] ?? ''),
                    becomes_do_it: (bool) ($change['becomes_do_it'] ?? false),
                ),
                (array) ($action['changes'] ?? []),
            )),
            emails_anyone: (bool) ($action['emails_anyone'] ?? false),
        );
    }
}
