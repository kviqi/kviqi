<?php

use App\Actions\StatusSet\Data\UpsertStatusData;
use App\Actions\StatusSet\UpdateStatus;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

describe('UpdateStatus action', function (): void {
    it('updates name, color, sort_order, and type', function (): void {
        $set = StatusSet::factory()->create();
        $openA = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->open()->create(['sort_order' => 1]); // second open so we can retype

        $data = UpsertStatusData::from([
            'name' => 'Ready',
            'color' => '#22C55E',
            'sort_order' => 5,
            'type' => 'active',
        ]);

        $result = app(UpdateStatus::class)->handle($openA, $data);

        expect($result->name)->toBe('READY');
        expect($result->color)->toBe('#22C55E');
        expect($result->sort_order)->toBe(5);
        expect($result->type)->toBe(StatusType::Active);
    });

    it('throws ValidationException when retyping the last open status away from open', function (): void {
        $set = StatusSet::factory()->create();
        $onlyOpen = Status::factory()->for($set)->open()->create();
        Status::factory()->for($set)->done()->create();

        $data = UpsertStatusData::from([
            'name' => $onlyOpen->name,
            'color' => null,
            'sort_order' => 0,
            'type' => 'active',
        ]);

        expect(fn () => app(UpdateStatus::class)->handle($onlyOpen, $data))
            ->toThrow(ValidationException::class);
    });

    it('throws ValidationException when retyping the last done status away from done', function (): void {
        $set = StatusSet::factory()->create();
        Status::factory()->for($set)->open()->create();
        $onlyDone = Status::factory()->for($set)->done()->create();

        $data = UpsertStatusData::from([
            'name' => $onlyDone->name,
            'color' => null,
            'sort_order' => 0,
            'type' => 'active',
        ]);

        expect(fn () => app(UpdateStatus::class)->handle($onlyDone, $data))
            ->toThrow(ValidationException::class);
    });

    it('allows retyping when there are multiple open statuses', function (): void {
        $set = StatusSet::factory()->create();
        $openA = Status::factory()->for($set)->open()->create(['name' => 'Open A '.uniqid(), 'sort_order' => 0]);
        Status::factory()->for($set)->open()->create(['name' => 'Open B '.uniqid(), 'sort_order' => 1]);
        Status::factory()->for($set)->done()->create();

        $data = UpsertStatusData::from([
            'name' => $openA->name,
            'color' => null,
            'sort_order' => 0,
            'type' => 'active',
        ]);

        $result = app(UpdateStatus::class)->handle($openA, $data);

        expect($result->type)->toBe(StatusType::Active);
    });

    it('throws ValidationException when name conflicts with another status in the same set', function (): void {
        $set = StatusSet::factory()->create();
        $statusA = Status::factory()->for($set)->active()->create(['name' => 'Name A '.uniqid()]);
        $statusB = Status::factory()->for($set)->active()->create(['name' => 'Name B '.uniqid()]);

        $data = UpsertStatusData::from([
            'name' => $statusB->name,
            'color' => null,
            'sort_order' => 0,
            'type' => 'active',
        ]);

        expect(fn () => app(UpdateStatus::class)->handle($statusA, $data))
            ->toThrow(ValidationException::class);
    });
});
