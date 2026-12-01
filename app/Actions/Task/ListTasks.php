<?php

namespace App\Actions\Task;

use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Models\Task;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class ListTasks
{
    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
        private readonly VisibleContainerIds $visibleContainerIds,
    ) {}

    /**
     * List tasks paginated (25 per page), optionally filtered by container.
     *
     * Stack admins receive all tasks in their stack; members receive only tasks
     * from containers they are members of. Platform admins receive all tasks.
     * An optional container_public_id filter is applied on top.
     *
     * @return LengthAwarePaginator<int, TaskData>
     */
    public function handle(User $user, ?string $containerPublicId = null, ?int $page = null): LengthAwarePaginator
    {
        $query = Task::with(TaskSecondaryPlacementHelper::taskPayloadRelations());

        $this->applyVisibleTasksScope->handle($query, $user);

        $visibleContainerIds = $this->visibleContainerIds->handle($user);

        return $query
            ->when($containerPublicId !== null, fn ($builder) => $builder->where(function ($containerQuery) use ($containerPublicId): void {
                $containerQuery
                    ->whereHas('container', fn ($q) => $q->where('public_id', $containerPublicId))
                    ->orWhereHas(
                        'secondaryPlacements.container',
                        fn ($placementQuery) => $placementQuery->where('public_id', $containerPublicId)
                    );
            }))
            ->orderBy('sort_order')
            ->paginate(25, page: $page)
            ->through(fn (Task $task) => TaskData::fromModel($task, $visibleContainerIds));
    }
}
