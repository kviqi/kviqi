<?php

namespace App\Actions\Routine\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A routine with its latest changes. Its history is paged apart, as `RoutineRunPageData`.
 */
#[TypeScript]
class RoutineDetailsData extends Data
{
    /**
     * @param  array<int, RoutineChangeData>  $changes
     */
    public function __construct(
        public readonly RoutineData $routine,
        #[DataCollectionOf(RoutineChangeData::class)]
        public readonly array $changes,
    ) {}
}
