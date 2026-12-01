<?php

namespace App\Actions\Routine\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of a routine's history, newest first.
 */
#[TypeScript]
class RoutineRunPageData extends Data
{
    /**
     * @param  array<int, RoutineRunData>  $runs
     */
    public function __construct(
        #[DataCollectionOf(RoutineRunData::class)]
        public readonly array $runs,
        public readonly int $page,
        public readonly bool $has_more,
    ) {}
}
