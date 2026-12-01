<?php

namespace App\Actions\Routine\Data;

use App\Enums\RoutineAction;
use App\Enums\RoutineChangeKind;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a routine's change log. `by_name` is null when kviqi made the change, such as
 * pausing it after failed runs. `fields` lists what an update changed, `do_it` the actions it
 * turned to Do it (on creation, the ones that started as Do it), and `reason` why it paused.
 * `proposed_by` is the agent run that proposed the change, which the person approved; owner only.
 */
#[TypeScript]
class RoutineChangeData extends Data
{
    /**
     * @param  list<string>|null  $fields
     * @param  list<RoutineAction>|null  $do_it
     */
    public function __construct(
        public readonly RoutineChangeKind $change,
        public readonly ?string $by_name,
        public readonly ?array $fields,
        public readonly ?string $reason,
        public readonly string $at,
        public readonly ?array $do_it = null,
        public readonly ?RoutineCreatorData $proposed_by = null,
    ) {}
}
