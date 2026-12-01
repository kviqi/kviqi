<?php

namespace App\Actions\Todo\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many open todos each Todos view holds: Active (not snoozed) and Upcoming (snoozed).
 */
#[TypeScript]
class TodoCountsData extends Data
{
    public function __construct(
        public readonly int $active,
        public readonly int $upcoming,
    ) {}
}
