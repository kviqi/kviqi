<?php

namespace App\Actions\Container\Data;

use App\Actions\SprintSeries\Data\SprintSeriesSummaryData;
use App\Enums\ContainerType;
use App\Models\Container;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SidebarContainerData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ContainerType $type,
        public readonly ?SprintSeriesSummaryData $sprint_series,
        public readonly ?string $sprint_series_role,
    ) {}

    public static function fromModel(Container $container): self
    {
        return new self(
            public_id: $container->public_id,
            name: $container->name,
            type: $container->type,
            sprint_series: $container->sprint_series_id !== null
                && $container->relationLoaded('sprintSeries')
                && $container->sprintSeries !== null
                ? SprintSeriesSummaryData::fromModel($container->sprintSeries)
                : null,
            sprint_series_role: $container->sprint_series_role,
        );
    }
}
