<?php

namespace App\Actions\StatusSet\Data;

use App\Actions\Container\Data\ContainerSummaryData;
use App\Models\StatusSet;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StatusSetData extends Data
{
    /**
     * @param  DataCollection<int, StatusData>  $statuses
     * @param  DataCollection<int, ContainerSummaryData>  $containers
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        #[DataCollectionOf(StatusData::class)]
        public readonly DataCollection $statuses,
        #[DataCollectionOf(ContainerSummaryData::class)]
        public readonly DataCollection $containers,
    ) {}

    public static function fromModel(StatusSet $statusSet): self
    {
        $containers = $statusSet->relationLoaded('containers')
            ? ContainerSummaryData::collect($statusSet->containers, DataCollection::class)
            : new DataCollection(ContainerSummaryData::class, []);

        return new self(
            key: $statusSet->key,
            name: $statusSet->name,
            statuses: StatusData::collect($statusSet->statuses, DataCollection::class),
            containers: $containers,
        );
    }
}
