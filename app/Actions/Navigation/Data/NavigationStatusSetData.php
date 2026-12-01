<?php

namespace App\Actions\Navigation\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class NavigationStatusSetData extends Data
{
    /**
     * @param  array<int, NavigationStatusData>  $statuses  in sort order
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        #[DataCollectionOf(NavigationStatusData::class)]
        public readonly array $statuses,
    ) {}
}
