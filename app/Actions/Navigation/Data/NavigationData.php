<?php

namespace App\Actions\Navigation\Data;

use App\Actions\Container\Data\SidebarContainerData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class NavigationData extends Data
{
    /**
     * @param  DataCollection<int, SidebarContainerData>  $containers
     * @param  DataCollection<int, NavigationStatusSetData>  $status_sets
     */
    public function __construct(
        #[DataCollectionOf(SidebarContainerData::class)]
        public readonly DataCollection $containers,
        #[DataCollectionOf(NavigationStatusSetData::class)]
        public readonly DataCollection $status_sets,
    ) {}
}
