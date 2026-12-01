<?php

use App\Actions\StatusSet\Data\UpsertStatusSetData;
use App\Actions\StatusSet\UpdateStatusSet;
use App\Models\Stack;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

describe('UpdateStatusSet action', function (): void {
    it('renames a status set and returns updated StatusSetData', function (): void {
        $set = StatusSet::factory()->create();
        $newName = 'Renamed Set '.uniqid();

        $result = app(UpdateStatusSet::class)->handle($set, UpsertStatusSetData::from(['name' => $newName]));

        expect($result->name)->toBe($newName);
        expect($result->key)->toBe($set->key);
        expect(StatusSet::find($set->id)->name)->toBe($newName);
    });

    it('allows renaming a set to its own current name', function (): void {
        $set = StatusSet::factory()->create();

        $result = app(UpdateStatusSet::class)->handle($set, UpsertStatusSetData::from(['name' => $set->name]));

        expect($result->name)->toBe($set->name);
    });

    it('throws ValidationException when name is taken by another set in the same stack', function (): void {
        $stack = Stack::factory()->create();
        $existing = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $toUpdate = StatusSet::factory()->create(['stack_id' => $stack->id]);

        expect(fn () => app(UpdateStatusSet::class)->handle(
            $toUpdate,
            UpsertStatusSetData::from(['name' => $existing->name])
        ))->toThrow(ValidationException::class);
    });
});
