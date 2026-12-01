<?php

namespace App\Actions\Task\Data;

use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\StatusSet\Data\StatusData;
use App\Models\TaskContainerPlacement;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TaskContainerPlacementData extends Data
{
    public function __construct(
        public readonly ContainerSummaryData $container,
        public readonly StatusData $status,
        public readonly int $sort_order,
        public readonly string $created_at,
        public readonly string $updated_at,
    ) {}

    /**
     * The placements in containers the viewer can see (null means every container).
     *
     * @param  Collection<int, TaskContainerPlacement>  $placements
     * @param  list<int>|null  $visibleContainerIds
     * @return Collection<int, TaskContainerPlacement>
     */
    public static function visibleTo(Collection $placements, ?array $visibleContainerIds): Collection
    {
        return $placements
            ->filter(fn (TaskContainerPlacement $placement): bool => $visibleContainerIds === null
                || in_array((int) $placement->container_id, $visibleContainerIds, true))
            ->values();
    }

    public static function fromModel(TaskContainerPlacement $placement): self
    {
        return new self(
            container: ContainerSummaryData::fromModel($placement->container),
            status: StatusData::fromModel($placement->status),
            sort_order: $placement->sort_order,
            created_at: $placement->created_at->toISOString(),
            updated_at: $placement->updated_at->toISOString(),
        );
    }
}
