<?php

namespace App\Actions\Container\Data;

use App\Actions\SprintSeries\Data\SprintSeriesSummaryData;
use App\Actions\StatusSet\Data\StatusSetData;
use App\Enums\ContainerType;
use App\Enums\ContainerView;
use App\Enums\ContainerVisibility;
use App\Models\Container;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ContainerData extends Data
{
    /**
     * @param  DataCollection<int, ContainerMemberData>  $users
     * @param  DataCollection<int, ContainerSavedViewData>  $saved_views
     */
    public function __construct(
        public readonly string $public_id,
        public readonly ContainerType $type,
        public readonly string $name,
        public readonly ?string $description,
        public readonly ContainerVisibility $visibility,
        public readonly bool $show_description,
        public readonly ContainerView $default_view,
        public readonly ?string $start_date,
        public readonly ?string $end_date,
        public readonly StatusSetData $status_set,
        #[DataCollectionOf(ContainerMemberData::class)]
        public readonly DataCollection $users,
        public readonly int $task_count,
        #[DataCollectionOf(ContainerSavedViewData::class)]
        public readonly DataCollection $saved_views,
        public readonly ?SprintSeriesSummaryData $sprint_series = null,
    ) {}

    public static function fromModel(Container $container): self
    {
        return new self(
            public_id: $container->public_id,
            type: $container->type,
            name: $container->name,
            description: $container->description,
            visibility: $container->visibility,
            show_description: $container->show_description,
            default_view: $container->default_view,
            start_date: $container->start_date?->toDateString(),
            end_date: $container->end_date?->toDateString(),
            status_set: StatusSetData::fromModel($container->statusSet),
            users: ContainerMemberData::collect($container->users, DataCollection::class),
            task_count: $container->tasks_count ?? $container->tasks()->count(),
            sprint_series: $container->sprint_series_id !== null && $container->relationLoaded('sprintSeries') && $container->sprintSeries !== null
                ? SprintSeriesSummaryData::fromModel($container->sprintSeries)
                : null,
            saved_views: $container->relationLoaded('savedViews')
                ? ContainerSavedViewData::collect($container->savedViews, DataCollection::class)
                : new DataCollection(ContainerSavedViewData::class, []),
        );
    }
}
