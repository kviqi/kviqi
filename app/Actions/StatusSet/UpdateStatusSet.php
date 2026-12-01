<?php

namespace App\Actions\StatusSet;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\StatusSet\Data\StatusSetData;
use App\Actions\StatusSet\Data\UpsertStatusSetData;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

class UpdateStatusSet
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Rename a status set, enforcing unique name within the stack.
     *
     * @throws ValidationException when the name is already taken by another set
     */
    public function handle(StatusSet $statusSet, UpsertStatusSetData $data): StatusSetData
    {
        if (StatusSet::where('stack_id', $statusSet->stack_id)
            ->where('name', $data->name)
            ->where('id', '!=', $statusSet->id)
            ->exists()) {
            throw ValidationException::withMessages([
                'name' => ['A status set with this name already exists.'],
            ]);
        }

        $statusSet->update(['name' => $data->name]);

        $this->broadcastStackChange->forStackId((int) $statusSet->stack_id, 'status_set', $statusSet->key);

        return StatusSetData::fromModel(
            $statusSet->refresh()->load([
                'statuses' => fn ($query) => $query->orderBy('sort_order'),
                'containers' => fn ($query) => $query->orderBy('name'),
            ])
        );
    }
}
