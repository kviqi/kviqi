<?php

namespace App\Actions\StatusSet;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\StatusSet\Data\ReorderStatusesData;
use App\Actions\StatusSet\Data\StatusSetData;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderStatuses
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Set each status type from its group and write sort order as Open, Active, Closed, then Done.
     *
     * @throws ValidationException when the groups do not match the set, or Open or Done is empty
     */
    public function handle(StatusSet $statusSet, ReorderStatusesData $data): StatusSetData
    {
        $statuses = $statusSet->statuses()->get()->keyBy('key');

        /** @var array<string, list<string>> $grouped */
        $grouped = [
            StatusType::Open->value => array_values($data->open),
            StatusType::Active->value => array_values($data->active),
            StatusType::Closed->value => array_values($data->closed),
            StatusType::Done->value => array_values($data->done),
        ];

        $submitted = collect($grouped)->flatten();
        $expected = $statuses->keys()->sort()->values()->all();
        $actual = $submitted->sort()->values()->all();

        if ($submitted->unique()->count() !== $submitted->count() || $expected !== $actual) {
            throw ValidationException::withMessages([
                'open' => ['The order must include each status in this set exactly once.'],
            ]);
        }

        if ($grouped[StatusType::Open->value] === [] || $grouped[StatusType::Done->value] === []) {
            throw ValidationException::withMessages([
                'open' => ['A status set needs at least one Open status and one Done status.'],
            ]);
        }

        DB::transaction(function () use ($grouped, $statuses): void {
            $sortOrder = 0;

            foreach ($grouped as $type => $keys) {
                foreach ($keys as $key) {
                    $status = $statuses->get($key);

                    if (! $status instanceof Status) {
                        throw ValidationException::withMessages([
                            'open' => ['The order must include each status in this set exactly once.'],
                        ]);
                    }

                    $status->update([
                        'type' => $type,
                        'sort_order' => $sortOrder,
                    ]);
                    $sortOrder++;
                }
            }
        });

        $this->broadcastStackChange->forStackId((int) $statusSet->stack_id, 'status_set', $statusSet->key);

        return StatusSetData::fromModel(
            $statusSet->refresh()->load([
                'statuses' => fn ($query) => $query->orderBy('sort_order'),
                'containers' => fn ($query) => $query->orderBy('name'),
            ]),
        );
    }
}
