<?php

namespace App\Actions\StatusSet;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Actions\StatusSet\Data\StatusSetData;
use App\Actions\StatusSet\Data\UpsertStatusSetData;
use App\Enums\StatusType;
use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateStatusSet
{
    public function __construct(
        private readonly GenerateStackKey $generateStackKey,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Create a new status set and auto-seed "Open" + "Done" statuses.
     *
     * @throws ValidationException when the name is already taken within the stack
     */
    public function handle(User $user, UpsertStatusSetData $data): StatusSetData
    {
        if (StatusSet::where('stack_id', $user->stack_id)->where('name', $data->name)->exists()) {
            throw ValidationException::withMessages([
                'name' => ['A status set with this name already exists.'],
            ]);
        }

        $statusSet = $this->createStatusSetWithDefaults($user, $data);

        $this->broadcastStackChange->forUser($user, 'status_set', $statusSet->key);

        return StatusSetData::fromModel($statusSet->load([
            'statuses' => fn ($query) => $query->orderBy('sort_order'),
            'containers' => fn ($query) => $query->orderBy('name'),
        ]));
    }

    private function createStatusSetWithDefaults(User $user, UpsertStatusSetData $data): StatusSet
    {
        return DB::transaction(function () use ($user, $data): StatusSet {
            $set = StatusSet::create([
                'stack_id' => $user->stack_id,
                'name' => $data->name,
                'key' => $this->generateStackKey->resolve(
                    providedKey: $data->key,
                    name: $data->name,
                    stackId: $user->stack_id,
                    modelClass: StatusSet::class,
                ),
            ]);

            $set->statuses()->createMany([
                ['key' => 'open', 'name' => 'Open', 'type' => StatusType::Open->value, 'sort_order' => 0],
                ['key' => 'done', 'name' => 'Done', 'type' => StatusType::Done->value, 'sort_order' => 1],
            ]);

            return $set;
        });
    }
}
