<?php

namespace App\Actions\StatusSet;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Container;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

class DeleteStatusSet
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Delete a status set.
     *
     * @throws ValidationException when any container (including soft-deleted) references this set
     */
    public function handle(StatusSet $statusSet): void
    {
        $containerCount = Container::withTrashed()
            ->where('status_set_id', $statusSet->id)
            ->count();

        if ($containerCount > 0) {
            throw ValidationException::withMessages([
                'status_set' => ['This status set is used by one or more containers and cannot be deleted.'],
            ]);
        }

        $stackId = (int) $statusSet->stack_id;
        $key = $statusSet->key;

        $statusSet->delete();

        $this->broadcastStackChange->forStackId($stackId, 'status_set', $key);
    }
}
