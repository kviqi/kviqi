<?php

namespace App\Actions\StatusSet;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Actions\StatusSet\Data\ReorderStatusesData;
use App\Actions\StatusSet\Data\StatusData;
use App\Actions\StatusSet\Data\UpsertStatusData;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

class CreateStatus
{
    public function __construct(
        private readonly GenerateStackKey $generateStackKey,
        private readonly ReorderStatuses $reorderStatuses,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Add a new status to a status set.
     *
     * @throws ValidationException when a status with the same name already exists in the set
     */
    public function handle(StatusSet $statusSet, UpsertStatusData $data): StatusData
    {
        $name = mb_strtoupper($data->name);

        $nameExists = $statusSet->statuses()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($nameExists) {
            throw ValidationException::withMessages([
                'name' => ['A status with this name already exists in this set.'],
            ]);
        }

        $key = $this->generateStackKey->resolveInScope(
            providedKey: $data->key,
            name: $name,
            scopeColumn: 'status_set_id',
            scopeId: $statusSet->id,
            modelClass: Status::class,
        );

        $status = $statusSet->statuses()->create([
            'key' => $key,
            'name' => $name,
            'color' => $data->color,
            'sort_order' => $data->sort_order,
            'type' => $data->type->value,
        ]);

        $this->reorderByType($statusSet);
        $status->refresh();

        $this->broadcastStackChange->forStackId((int) $statusSet->stack_id, 'status', $status->key);

        return StatusData::fromModel($status);
    }

    /**
     * Place the new status with its type: Open, then Active, then Closed, then Done.
     */
    private function reorderByType(StatusSet $statusSet): void
    {
        $groups = [
            StatusType::Open->value => [],
            StatusType::Active->value => [],
            StatusType::Closed->value => [],
            StatusType::Done->value => [],
        ];

        foreach ($statusSet->statuses()->orderBy('sort_order')->orderBy('id')->get() as $status) {
            $groups[$status->type->value][] = $status->key;
        }

        if ($groups[StatusType::Open->value] === [] || $groups[StatusType::Done->value] === []) {
            return;
        }

        $this->reorderStatuses->handle($statusSet, new ReorderStatusesData(
            open: $groups[StatusType::Open->value],
            active: $groups[StatusType::Active->value],
            closed: $groups[StatusType::Closed->value],
            done: $groups[StatusType::Done->value],
        ));
    }
}
