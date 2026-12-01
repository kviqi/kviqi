<?php

namespace App\Actions\StatusSet;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\StatusSet\Data\StatusData;
use App\Actions\StatusSet\Data\UpsertStatusData;
use App\Enums\StatusType;
use App\Models\Status;
use Illuminate\Validation\ValidationException;

class UpdateStatus
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Update a status's name, color, sort_order, and type.
     *
     * Guards: cannot retype away from open/done if it is the set's last status of that type.
     *
     * @throws ValidationException when retyping the last open or done status
     */
    public function handle(Status $status, UpsertStatusData $data): StatusData
    {
        $status->loadMissing('statusSet');

        $name = mb_strtoupper($data->name);
        $isChangingType = $status->type !== $data->type;

        if ($isChangingType && in_array($status->type, [StatusType::Open, StatusType::Done], true)) {
            $remainingOfType = $status->statusSet
                ->statuses()
                ->where('type', $status->type->value)
                ->where('id', '!=', $status->id)
                ->count();

            if ($remainingOfType === 0) {
                throw ValidationException::withMessages([
                    'type' => [
                        sprintf(
                            'Cannot retype this status: it is the only "%s" status in the set.',
                            $status->type->value
                        ),
                    ],
                ]);
            }
        }

        $nameConflict = $status->statusSet
            ->statuses()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->where('id', '!=', $status->id)
            ->exists();

        if ($nameConflict) {
            throw ValidationException::withMessages([
                'name' => ['A status with this name already exists in this set.'],
            ]);
        }

        $status->update([
            'name' => $name,
            'color' => $data->color,
            'sort_order' => $data->sort_order,
            'type' => $data->type->value,
        ]);

        $this->broadcastStackChange->forStackId((int) $status->statusSet->stack_id, 'status', $status->key);

        return StatusData::fromModel($status->refresh());
    }
}
