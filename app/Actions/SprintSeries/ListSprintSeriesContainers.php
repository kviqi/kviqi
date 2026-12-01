<?php

namespace App\Actions\SprintSeries;

use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\SprintSeries\Data\SprintSeriesContainerData;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\User;
use Spatie\LaravelData\DataCollection;

class ListSprintSeriesContainers
{
    public function __construct(
        private readonly VisibleContainerIds $visibleContainerIds,
    ) {}

    /**
     * The series' backlog first, then its sprints, newest first, each with how many tasks it holds.
     * `can_open` is false when this viewer cannot open that container's board.
     *
     * @return DataCollection<int, SprintSeriesContainerData>
     */
    public function handle(SprintSeries $series, User $viewer): DataCollection
    {
        $containers = $series->containers()
            ->withCount(['tasks', 'taskContainerPlacements'])
            ->orderByRaw("case when sprint_series_role = 'backlog' then 0 else 1 end")
            ->orderByDesc('series_sequence')
            ->orderBy('id')
            ->get();

        $visibleContainerIds = $this->visibleContainerIds->handle($viewer);

        return SprintSeriesContainerData::collect($containers->map(
            fn (Container $container): SprintSeriesContainerData => SprintSeriesContainerData::fromModel(
                $container,
                $visibleContainerIds === null || in_array((int) $container->id, $visibleContainerIds, true),
            ),
        )->all(), DataCollection::class);
    }
}
