<?php

use App\Actions\StatusSet\Data\ReorderStatusesData;
use App\Actions\StatusSet\ReorderStatuses;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

describe('ReorderStatuses action', function (): void {
    it('rewrites sort order inside a group as Open then Active then Done', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $activeA = Status::factory()->for($set)->active()->create(['sort_order' => 1]);
        $activeB = Status::factory()->for($set)->active()->create(['sort_order' => 2]);
        $done = Status::factory()->for($set)->done()->create(['sort_order' => 3]);

        $result = app(ReorderStatuses::class)->handle($set, ReorderStatusesData::from([
            'open' => [$open->key],
            'active' => [$activeB->key, $activeA->key],
            'closed' => [],
            'done' => [$done->key],
        ]));

        expect($result->statuses->toCollection()->pluck('key')->all())->toBe([
            $open->key,
            $activeB->key,
            $activeA->key,
            $done->key,
        ]);
    });

    it('moves a status into another group and keeps Open then Active then Done', function (): void {
        $set = StatusSet::factory()->create();
        $openA = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $openB = Status::factory()->for($set)->open()->create(['sort_order' => 1]);
        $done = Status::factory()->for($set)->done()->create(['sort_order' => 2]);

        app(ReorderStatuses::class)->handle($set, ReorderStatusesData::from([
            'open' => [$openA->key],
            'active' => [$openB->key],
            'closed' => [],
            'done' => [$done->key],
        ]));

        expect($openB->refresh()->type)->toBe(StatusType::Active);
        expect($openA->refresh()->sort_order)->toBe(0);
        expect($openB->refresh()->sort_order)->toBe(1);
        expect($done->refresh()->sort_order)->toBe(2);
    });

    it('rejects an order that drops a status', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create();
        Status::factory()->for($set)->done()->create();

        expect(fn () => app(ReorderStatuses::class)->handle($set, ReorderStatusesData::from([
            'open' => [$open->key],
            'active' => [],
            'closed' => [],
            'done' => [],
        ])))->toThrow(ValidationException::class);
    });

    it('rejects moving the only open status out of Open', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create();
        $done = Status::factory()->for($set)->done()->create();

        expect(fn () => app(ReorderStatuses::class)->handle($set, ReorderStatusesData::from([
            'open' => [],
            'active' => [$open->key],
            'closed' => [],
            'done' => [$done->key],
        ])))->toThrow(ValidationException::class);
    });
});
