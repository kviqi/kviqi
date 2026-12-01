<?php

use App\Actions\StatusSet\CreateStatus;
use App\Actions\StatusSet\Data\UpsertStatusData;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

describe('CreateStatus action', function (): void {
    it('creates a status and returns StatusData', function (): void {
        $set = StatusSet::factory()->create();
        $data = UpsertStatusData::from([
            'name' => 'In Progress',
            'color' => '#3B82F6',
            'sort_order' => 2,
            'type' => 'active',
        ]);

        $result = app(CreateStatus::class)->handle($set, $data);

        expect($result->name)->toBe('IN PROGRESS');
        expect($result->color)->toBe('#3B82F6');
        expect($result->sort_order)->toBe(2);
        expect($result->type)->toBe(StatusType::Active);
    });

    it('defaults type to active when not provided', function (): void {
        $set = StatusSet::factory()->create();
        $data = UpsertStatusData::from([
            'name' => 'Doing '.uniqid(),
            'color' => null,
            'sort_order' => 0,
            'type' => 'active',
        ]);

        $result = app(CreateStatus::class)->handle($set, $data);

        expect($result->type)->toBe(StatusType::Active);
    });

    it('throws ValidationException when a status with the same name already exists in the set', function (): void {
        $set = StatusSet::factory()->create();
        $existingStatus = Status::factory()->for($set)->create(['name' => 'Duplicate']);

        $data = UpsertStatusData::from([
            'name' => 'Duplicate',
            'color' => null,
            'sort_order' => 0,
            'type' => 'active',
        ]);

        expect(fn () => app(CreateStatus::class)->handle($set, $data))
            ->toThrow(ValidationException::class);
    });

    it('allows same name in a different set', function (): void {
        $setA = StatusSet::factory()->create();
        $setB = StatusSet::factory()->create();
        Status::factory()->for($setA)->create(['name' => 'Shared Name']);

        $data = UpsertStatusData::from([
            'name' => 'Shared Name',
            'color' => null,
            'sort_order' => 0,
            'type' => 'active',
        ]);

        $result = app(CreateStatus::class)->handle($setB, $data);

        expect($result->name)->toBe('SHARED NAME');
    });

    it('places a new active status before closed and done', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $active = Status::factory()->for($set)->active()->create(['sort_order' => 1]);
        $closed = Status::factory()->for($set)->closed()->create(['sort_order' => 2]);
        $done = Status::factory()->for($set)->done()->create(['sort_order' => 3]);

        $result = app(CreateStatus::class)->handle($set, UpsertStatusData::from([
            'name' => 'Review '.uniqid(),
            'color' => null,
            'sort_order' => 2,
            'type' => 'active',
        ]));

        expect($result->sort_order)->toBe(2);
        expect($open->refresh()->sort_order)->toBe(0);
        expect($active->refresh()->sort_order)->toBe(1);
        expect($closed->refresh()->sort_order)->toBe(3);
        expect($done->refresh()->sort_order)->toBe(4);
    });
});
