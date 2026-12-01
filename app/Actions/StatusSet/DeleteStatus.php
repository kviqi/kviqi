<?php

namespace App\Actions\StatusSet;

use App\Actions\Realtime\BroadcastStackChange;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteStatus
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Delete a status from its set.
     *
     * Guards:
     * - Cannot delete if any live task or secondary placement uses it.
     * - Cannot delete the set's last open or done status.
     *
     * Deleted placements on the status are removed for good, and deleted tasks move
     * to another status in the set (same type first), so the delete is not blocked by them.
     *
     * @throws ValidationException on any guard violation
     */
    public function handle(Status $status): void
    {
        $status->loadMissing('statusSet');

        $isInUse = Task::query()->where('status_id', $status->id)->exists()
            || TaskContainerPlacement::query()->where('status_id', $status->id)->exists();

        if ($isInUse) {
            throw ValidationException::withMessages([
                'status' => ['This status is used by one or more tasks or secondary placements and cannot be deleted.'],
            ]);
        }

        if (in_array($status->type, [StatusType::Open, StatusType::Done], true)) {
            $remainingOfType = $status->statusSet
                ->statuses()
                ->where('type', $status->type->value)
                ->where('id', '!=', $status->id)
                ->count();

            if ($remainingOfType === 0) {
                throw ValidationException::withMessages([
                    'status' => [
                        sprintf(
                            'Cannot delete the only "%s" status in this set.',
                            $status->type->value
                        ),
                    ],
                ]);
            }
        }

        $stackId = (int) $status->statusSet->stack_id;
        $key = $status->key;

        DB::transaction(function () use ($status): void {
            TaskContainerPlacement::onlyTrashed()->where('status_id', $status->id)->forceDelete();
            $this->moveTrashedTasksOffStatus($status);

            $status->delete();
        });

        $this->broadcastStackChange->forStackId($stackId, 'status', $key);
    }

    private function moveTrashedTasksOffStatus(Status $status): void
    {
        $trashedTasks = Task::onlyTrashed()->where('status_id', $status->id);

        if (! $trashedTasks->exists()) {
            return;
        }

        $replacementId = $status->statusSet
            ->statuses()
            ->where('id', '!=', $status->id)
            ->reorder()
            ->orderByRaw('type = ? desc', [$status->type->value])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');

        $trashedTasks->toBase()->update(['status_id' => $replacementId]);
    }
}
