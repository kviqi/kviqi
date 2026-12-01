<?php

use App\Actions\Container\CreateContainer;
use App\Actions\Container\Data\CreateContainerData;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('CreateContainer action', function (): void {
    it('creates a list container and returns ContainerData with public_id', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);

        $data = CreateContainerData::from([
            'type' => 'list',
            'name' => 'Backlog '.uniqid(),
            'description' => null,
            'status_set_key' => $set->key,
            'start_date' => null,
            'end_date' => null,
        ]);

        $result = app(CreateContainer::class)->handle($admin, $data);

        expect($result->type)->toBe(ContainerType::List);
        expect($result->name)->toBe($data->name);
        expect($result->public_id)->toHaveLength(8);
        expect($result->public_id)->toMatch('/^[23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ]{8}$/');
        expect(Container::where('public_id', $result->public_id)->exists())->toBeTrue();
    });

    it('rejects a status set from another stack', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $otherSet = StatusSet::factory()->create();

        $data = CreateContainerData::from([
            'type' => 'list',
            'name' => 'Invalid '.uniqid(),
            'description' => null,
            'status_set_key' => $otherSet->key,
            'start_date' => null,
            'end_date' => null,
        ]);

        expect(fn () => app(CreateContainer::class)->handle($admin, $data))
            ->toThrow(ValidationException::class);
    });

    it('rejects sprint type and directs clients to sprint series', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);

        expect(fn () => CreateContainerData::validateAndCreate([
            'type' => 'sprint',
            'name' => 'Standalone Sprint '.uniqid(),
            'description' => null,
            'status_set_key' => $set->key,
            'start_date' => '2026-07-01',
            'end_date' => null,
        ]))->toThrow(ValidationException::class);
    });

    it('does not auto-default end_date for project containers', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);

        $data = CreateContainerData::from([
            'type' => 'project',
            'name' => 'Project No End '.uniqid(),
            'description' => null,
            'status_set_key' => $set->key,
            'start_date' => '2026-07-01',
            'end_date' => null,
        ]);

        $result = app(CreateContainer::class)->handle($admin, $data);

        expect($result->end_date)->toBeNull();
    });

    it('auto-attaches the creating user to the new container', function (): void {
        $stack = Stack::factory()->create();
        $member = User::factory()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);

        $data = CreateContainerData::from([
            'type' => 'list',
            'name' => 'Member Board '.uniqid(),
            'description' => null,
            'status_set_key' => $set->key,
            'start_date' => null,
            'end_date' => null,
        ]);

        $result = app(CreateContainer::class)->handle($member, $data);

        $container = Container::where('public_id', $result->public_id)->firstOrFail();

        expect($container->users()->where('users.id', $member->id)->exists())->toBeTrue();
    });

    it('type is stored as given (immutable after creation — stored correctly)', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);

        $data = CreateContainerData::from([
            'type' => 'project',
            'name' => 'Proj '.uniqid(),
            'description' => null,
            'status_set_key' => $set->key,
            'start_date' => null,
            'end_date' => null,
        ]);

        $result = app(CreateContainer::class)->handle($admin, $data);

        expect($result->type)->toBe(ContainerType::Project);
    });
});
