<?php

use App\Actions\Container\Data\UpdateContainerData;
use App\Actions\Container\UpdateContainer;
use App\Enums\ContainerType;
use App\Enums\ContainerVisibility;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;

describe('UpdateContainer action', function (): void {
    it('updates name, description, and status_set_key', function (): void {
        $stack = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $newSet = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->create([
            'stack_id' => $stack->id,
            'status_set_id' => $set->id,
        ]);

        $data = UpdateContainerData::from([
            'name' => 'Updated Name '.uniqid(),
            'description' => 'Updated description',
            'status_set_key' => $newSet->key,
            'start_date' => null,
            'end_date' => null,
        ]);

        $result = app(UpdateContainer::class)->handle($container, $data);

        expect($result->name)->toBe($data->name);
        expect($result->description)->toBe('Updated description');
        expect($result->status_set->key)->toBe($newSet->key);
    });

    it('does not change the type on update (type is immutable)', function (): void {
        $stack = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->project()->create([
            'stack_id' => $stack->id,
            'status_set_id' => $set->id,
        ]);

        $data = UpdateContainerData::from([
            'name' => $container->name,
            'description' => null,
            'status_set_key' => $set->key,
            'start_date' => null,
            'end_date' => null,
        ]);

        $result = app(UpdateContainer::class)->handle($container, $data);

        expect($result->type)->toBe(ContainerType::Project);
        expect(Container::find($container->id)->type)->toBe(ContainerType::Project);
    });

    it('updates start_date and end_date', function (): void {
        $stack = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->sprint()->create([
            'stack_id' => $stack->id,
            'status_set_id' => $set->id,
        ]);

        $data = UpdateContainerData::from([
            'name' => $container->name,
            'description' => null,
            'status_set_key' => $set->key,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-31',
        ]);

        $result = app(UpdateContainer::class)->handle($container, $data);

        expect($result->start_date)->toBe('2026-08-01');
        expect($result->end_date)->toBe('2026-08-31');
    });

    it('saves visibility, description display, and invited people', function (): void {
        $fixture = stackFixture();

        $data = UpdateContainerData::from([
            'name' => 'Shared board',
            'description' => 'Visible to the stack',
            'status_set_key' => $fixture['set']->key,
            'start_date' => null,
            'end_date' => null,
            'visibility' => ContainerVisibility::Stack->value,
            'show_description' => true,
            'sync_users' => true,
            'user_emails' => [$fixture['member']->email],
        ]);

        $result = app(UpdateContainer::class)->handle($fixture['container'], $data, $fixture['admin']);

        expect($result->visibility)->toBe(ContainerVisibility::Stack);
        expect($result->show_description)->toBeTrue();
        expect($result->description)->toBe('Visible to the stack');
        expect($fixture['container']->users()->pluck('email')->all())->toBe([$fixture['member']->email]);
    });

    it('keeps visibility when an update omits it', function (): void {
        $fixture = stackFixture();
        $fixture['container']->update(['visibility' => ContainerVisibility::Stack]);

        $data = UpdateContainerData::from([
            'name' => 'Renamed only',
            'description' => $fixture['container']->description,
            'status_set_key' => $fixture['set']->key,
            'start_date' => null,
            'end_date' => null,
        ]);

        $result = app(UpdateContainer::class)->handle($fixture['container']->fresh(), $data);

        expect($result->name)->toBe('Renamed only');
        expect($result->visibility)->toBe(ContainerVisibility::Stack);
    });

    it('saves whether done tasks show by default', function (bool $before, bool $after): void {
        $fixture = stackFixture();
        $fixture['container']->update(['show_done_by_default' => $before]);

        $data = UpdateContainerData::validateAndCreate([
            'name' => $fixture['container']->name,
            'status_set_key' => $fixture['set']->key,
            'show_done_by_default' => $after,
        ]);

        $result = app(UpdateContainer::class)->handle($fixture['container']->fresh(), $data);

        expect($result->show_done_by_default)->toBe($after);
        expect($fixture['container']->fresh()->show_done_by_default)->toBe($after);
    })->with([
        'turned on' => [false, true],
        'turned off' => [true, false],
    ]);

    it('keeps whether done tasks show by default when an update omits it', function (bool $current): void {
        $fixture = stackFixture();
        $fixture['container']->update(['show_done_by_default' => $current]);

        $data = UpdateContainerData::validateAndCreate([
            'name' => 'Renamed only',
            'status_set_key' => $fixture['set']->key,
        ]);

        $result = app(UpdateContainer::class)->handle($fixture['container']->fresh(), $data);

        expect($result->name)->toBe('Renamed only');
        expect($result->show_done_by_default)->toBe($current);
        expect($fixture['container']->fresh()->show_done_by_default)->toBe($current);
    })->with(['on' => true, 'off' => false]);

    it('rejects a show done default that is not a boolean', function (): void {
        expectValidationError(fn () => UpdateContainerData::validateAndCreate([
            'name' => 'Board',
            'status_set_key' => 'any',
            'show_done_by_default' => 'sometimes',
        ]), 'show_done_by_default');
    });

    it('creates a stack status set and moves tasks onto it', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
        ]);

        $data = UpdateContainerData::from([
            'name' => $fixture['container']->name,
            'description' => null,
            'status_set_key' => $fixture['set']->key,
            'start_date' => null,
            'end_date' => null,
            'new_status_set_name' => 'Container set '.uniqid(),
        ]);

        $result = app(UpdateContainer::class)->handle($fixture['container'], $data, $fixture['user']);
        $task->refresh();
        $movedStatus = Status::query()->find($task->status_id);

        expect($result->status_set->key)->not->toBe($fixture['set']->key);
        expect($result->status_set->name)->toBe($data->new_status_set_name);
        expect($movedStatus)->not->toBeNull();
        expect($movedStatus->status_set_id)->not->toBe($fixture['set']->id);
        expect($movedStatus->type)->toBe(StatusType::Open);
    });
});
