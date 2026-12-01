<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\ReorderSubtaskData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

class ReorderSubtask
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Task $parent, Task $subtask, ReorderSubtaskData $data, ?User $user = null): TaskData
    {
        if ((int) $subtask->parent_task_id !== (int) $parent->id) {
            throw ValidationException::withMessages([
                'subtask' => ['The subtask does not belong to this parent task.'],
            ]);
        }

        DB::transaction(function () use ($parent, $subtask, $data): void {
            $siblings = Task::where('parent_task_id', $parent->id)
                ->where('id', '!=', $subtask->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'public_id', 'sort_order']);

            $position = $data->after_public_id instanceof Optional
                ? $data->position
                : $this->placements->indexAfter(
                    $siblings->map(fn (Task $sibling): string => $sibling->public_id)->all(),
                    $data->after_public_id,
                );

            $currentSortOrders = $siblings->pluck('sort_order', 'id')->all();
            $orderedIds = $this->placements->orderedSiblingIdsWithMovedItem(
                $siblings->pluck('id')->all(),
                $subtask->id,
                $position ?? $siblings->count(),
            );

            foreach ($orderedIds as $index => $siblingId) {
                if (($currentSortOrders[$siblingId] ?? null) !== $index) {
                    Task::whereKey($siblingId)->toBase()->update(['sort_order' => $index]);
                }
            }
        });

        $subtask->refresh();

        $subtask->loadMissing('container');
        $this->broadcastStackChange->forStackId((int) $subtask->container->stack_id, 'task', $subtask->public_id);

        return $this->placements->taskData($subtask, $user);
    }
}
