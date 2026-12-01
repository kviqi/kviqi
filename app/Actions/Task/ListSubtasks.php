<?php

namespace App\Actions\Task;

use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

class ListSubtasks
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly VisibleContainerIds $visibleContainerIds,
    ) {}

    /**
     * @return Collection<int, TaskData>
     */
    public function handle(Task $parent, ?User $viewer = null): Collection
    {
        $visibleContainerIds = $viewer === null ? null : $this->visibleContainerIds->handle($viewer);

        return Task::query()
            ->with(TaskSecondaryPlacementHelper::taskPayloadRelations())
            ->withCount('subtasks')
            ->where('parent_task_id', $parent->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Task $subtask): TaskData => TaskData::fromModel($subtask, $visibleContainerIds));
    }
}
