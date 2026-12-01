<?php

use App\Actions\StatusSet\CreateStatusSet;
use App\Actions\StatusSet\Data\UpsertStatusSetData;
use App\Enums\StatusType;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('CreateStatusSet action', function (): void {
    it('creates a status set and returns StatusSetData', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $name = 'Test Set '.uniqid();
        $data = UpsertStatusSetData::from(['name' => $name]);

        $result = app(CreateStatusSet::class)->handle($admin, $data);

        expect($result->name)->toBe($name);
        expect($result->key)->toBeString();
        expect($result->key)->not->toBeEmpty();
        expect(StatusSet::where('stack_id', $admin->stack_id)->where('name', $name)->exists())->toBeTrue();
    });

    it('auto-seeds an Open status of type open', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $name = 'Set With Open '.uniqid();

        $result = app(CreateStatusSet::class)->handle($admin, UpsertStatusSetData::from(['name' => $name]));

        $statuses = $result->statuses->toCollection();
        $openStatuses = $statuses->filter(fn ($s) => $s->type === StatusType::Open);
        expect($openStatuses->count())->toBe(1);
        expect($openStatuses->first()->name)->toBe('Open');
    });

    it('auto-seeds a Done status of type done', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $name = 'Set With Done '.uniqid();

        $result = app(CreateStatusSet::class)->handle($admin, UpsertStatusSetData::from(['name' => $name]));

        $statuses = $result->statuses->toCollection();
        $doneStatuses = $statuses->filter(fn ($s) => $s->type === StatusType::Done);
        expect($doneStatuses->count())->toBe(1);
        expect($doneStatuses->first()->name)->toBe('Done');
    });

    it('auto-seeds exactly two statuses total', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $name = 'Exact Two '.uniqid();

        $result = app(CreateStatusSet::class)->handle($admin, UpsertStatusSetData::from(['name' => $name]));

        expect($result->statuses->toCollection())->toHaveCount(2);
    });

    it('throws ValidationException when name already exists in the same stack', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);

        expect(fn () => app(CreateStatusSet::class)->handle($admin, UpsertStatusSetData::from(['name' => $set->name])))
            ->toThrow(ValidationException::class);
    });

    it('allows the same status set name in different stacks', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $adminA = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);
        $name = 'Shared Set '.uniqid();
        StatusSet::factory()->create(['stack_id' => $stackB->id, 'name' => $name]);

        $result = app(CreateStatusSet::class)->handle($adminA, UpsertStatusSetData::from(['name' => $name]));

        expect($result->name)->toBe($name);
        expect(StatusSet::where('stack_id', $stackA->id)->where('name', $name)->exists())->toBeTrue();
    });

    it('allows an explicit key on create', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $name = 'Product Workflow '.uniqid();

        $result = app(CreateStatusSet::class)->handle($admin, UpsertStatusSetData::from([
            'name' => $name,
            'key' => 'product-workflow',
        ]));

        expect($result->key)->toBe('product-workflow');
    });

    it('throws ValidationException when key already exists in the same stack', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        StatusSet::factory()->create(['stack_id' => $stack->id, 'key' => 'shared-key']);

        expect(fn () => app(CreateStatusSet::class)->handle($admin, UpsertStatusSetData::from([
            'name' => 'Another Set '.uniqid(),
            'key' => 'shared-key',
        ])))->toThrow(ValidationException::class);
    });

    it('fails validation when name is missing', function (): void {
        expect(fn () => UpsertStatusSetData::validateAndCreate([]))
            ->toThrow(ValidationException::class);
    });
});
