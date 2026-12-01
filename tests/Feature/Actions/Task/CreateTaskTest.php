<?php

use App\Actions\Task\CreateTask;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('CreateTask action', function (): void {
    it('creates a task and returns TaskData', function (): void {
        $fixture = taskFixture();

        $data = createTaskData($fixture['container'], [
            'title' => 'My Task '.uniqid(),
        ]);

        $result = app(CreateTask::class)->handle($fixture['user'], $data);

        expect($result->title)->toBe($data->title);
        expect($result->public_id)->toHaveLength(10);
        expect($result->status->key)->toBe($fixture['open']->key);
        expect(Task::where('title', $data->title)->exists())->toBeTrue();
    });

    it('defaults status to the container set first open status by sort_order', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $openFirst = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->open()->create(['sort_order' => 2]);
        Status::factory()->for($set)->done()->create(['sort_order' => 5]);
        $container = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);

        $data = createTaskData($container, [
            'title' => 'Default Status '.uniqid(),
        ]);

        $result = app(CreateTask::class)->handle($user, $data);

        expect($result->status->key)->toBe($openFirst->key);
    });

    it('uses a provided status_key that belongs to the container set', function (): void {
        $fixture = taskFixture();

        $data = createTaskData($fixture['container'], [
            'title' => 'Explicit Status '.uniqid(),
            'status_key' => $fixture['done']->key,
        ]);

        $result = app(CreateTask::class)->handle($fixture['user'], $data);

        expect($result->status->key)->toBe($fixture['done']->key);
    });

    it('throws ValidationException when the provided status does not belong to the container set', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $setA = StatusSet::factory()->create(['stack_id' => $stack->id]);
        Status::factory()->for($setA)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setA)->done()->create(['sort_order' => 1]);
        $containerA = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $setA->id]);

        $setB = StatusSet::factory()->create();
        $foreignStatus = Status::factory()->for($setB)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setB)->done()->create(['sort_order' => 1]);

        $data = createTaskData($containerA, [
            'title' => 'Foreign Status '.uniqid(),
            'status_key' => $foreignStatus->key,
        ]);

        expect(fn () => app(CreateTask::class)->handle($user, $data))
            ->toThrow(ValidationException::class);
    });

    it('appends task to the end of the (container, status) group via sort_order', function (): void {
        $fixture = taskFixture();

        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 0]);
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 1]);

        $data = createTaskData($fixture['container'], [
            'title' => 'Appended '.uniqid(),
        ]);

        $result = app(CreateTask::class)->handle($fixture['user'], $data);

        expect($result->sort_order)->toBe(2);
    });

    it('syncs assignees and stakeholders pivots', function (): void {
        $fixture = taskFixture();
        $assignee = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $stakeholder = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $data = createTaskData($fixture['container'], [
            'title' => 'With Users '.uniqid(),
            'assignee_emails' => [$assignee->email],
            'stakeholder_emails' => [$stakeholder->email],
        ]);

        $result = app(CreateTask::class)->handle($fixture['user'], $data);

        $task = Task::where('public_id', $result->public_id)->firstOrFail();
        expect($task->assignees->pluck('id')->toArray())->toContain($assignee->id);
        expect($task->stakeholders->pluck('id')->toArray())->toContain($stakeholder->id);
    });

    it('logs a created activity row', function (): void {
        $fixture = taskFixture();
        $this->actingAs($fixture['user']);

        $data = createTaskData($fixture['container'], [
            'title' => 'Log Created '.uniqid(),
        ]);

        $result = app(CreateTask::class)->handle($fixture['user'], $data);

        $task = Task::where('public_id', $result->public_id)->firstOrFail();
        $log = $task->activityLogs()->where('event', 'created')->first();
        expect($log)->not->toBeNull();
        expect($log->user_id)->toBe($fixture['user']->id);
        expect($log->to_container_id)->toBe($fixture['container']->id);
        expect($log->to_status_id)->toBe($fixture['open']->id);
        expect($log->to_status_name)->toBe($fixture['open']->name);
        expect($log->to_status_type)->toBe($fixture['open']->type->value);
    });

    it('assigns local and global tags supplied on create', function (): void {
        $fixture = taskFixture();
        $local = Tag::factory()->for($fixture['container'])->create();
        $global = Tag::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => null,
        ]);

        $result = app(CreateTask::class)->handle($fixture['user'], createTaskData($fixture['container'], [
            'title' => 'Tagged '.uniqid(),
            'tag_public_ids' => [$local->public_id, $global->public_id],
        ]));

        expect(collect($result->tags->all())->pluck('public_id')->all())
            ->toEqualCanonicalizing([$local->public_id, $global->public_id]);
    });
});
