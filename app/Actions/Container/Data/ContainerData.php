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
        public readonly bool $show_done_by_default,
        public readonly ContainerView $default_view,
        public readonly ?string $start_date,
        public readonly ?string $end_date,
        public readonly StatusSetData $status_set,
        #[DataCollectionOf(ContainerMemberData::class)]
        public readonly DataCollection $users,
        public readonly int $task_count,
        /** Top-level tasks shown here that aren't done, as the list shows them by default. */
        public readonly int $open_task_count,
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
            show_done_by_default: $container->show_done_by_default,
            default_view: $container->default_view,
            start_date: $container->start_date?->toDateString(),
            end_date: $container->end_date?->toDateString(),
            status_set: StatusSetData::fromModel($container->statusSet),
            users: ContainerMemberData::collect($container->users, DataCollection::class),
            task_count: $container->tasks_count ?? $container->tasks()->count(),
            open_task_count: self::openTaskCount($container),
            sprint_series: $container->sprint_series_id !== null && $container->relationLoaded('sprintSeries') && $container->sprintSeries !== null
                ? SprintSeriesSummaryData::fromModel($container->sprintSeries)
                : null,
            saved_views: $container->relationLoaded('savedViews')
                ? ContainerSavedViewData::collect($container->savedViews, DataCollection::class)
                : new DataCollection(ContainerSavedViewData::class, []),
        );
    }

    /**
     * Uses the counts from `Container::openTaskCounts()` when the query
     * loaded them, and loads them otherwise.
     */
    private static function openTaskCount(Container $container): int
    {
        if ($container->getAttribute('open_tasks_count') === null) {
            $container->loadCount(Container::openTaskCounts());
        }

        return (int) $container->getAttribute('open_tasks_count') + (int) $container->getAttribute('open_placements_count');
    }
}
