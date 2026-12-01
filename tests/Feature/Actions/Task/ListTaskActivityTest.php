<?php

use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\TaskActivityLogData;
use App\Actions\Task\ListTaskActivity;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use Carbon\Carbon;

describe('ListTaskActivity action', function (): void {
    it('returns activity logs as TaskActivityLogData objects', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($open, 'status')->create();

        $result = app(ListTaskActivity::class)->handle($task);

        expect($result)->not->toBeEmpty();
        expect($result->first())->toBeInstanceOf(TaskActivityLogData::class);
    });

    it('returns logs ordered newest-first', function (): void {
        $fixture = taskFixture();
        $done = Status::factory()->for($fixture['set'])->done()->create(['sort_order' => 3]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $this->actingAs($fixture['user']);

        app(ChangeTaskStatus::class)->handle($task, ChangeTaskStatusData::from(['status_key' => $done->key]));

        $result = app(ListTaskActivity::class)->handle($task);

        expect($result->count())->toBeGreaterThanOrEqual(2);

        // Verify newest-first ordering (created_at of first >= second)
        $first = Carbon::parse($result->get(0)->created_at);
        $second = Carbon::parse($result->get(1)->created_at);
        expect($first->gte($second))->toBeTrue();
    });

    it('includes user on the log row', function (): void {
        $fixture = taskFixture();
        $this->actingAs($fixture['user']);

        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = app(ListTaskActivity::class)->handle($task);

        $createdLog = $result->first(fn ($log) => $log->event->value === 'created');
        expect($createdLog)->not->toBeNull();
        expect($createdLog->user?->name)->toBe($fixture['user']->name);
    });

    it('returns only logs for the given task', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        $taskA = Task::factory()->for($container)->for($open, 'status')->create();
        $taskB = Task::factory()->for($container)->for($open, 'status')->create();

        $resultA = app(ListTaskActivity::class)->handle($taskA);

        $ids = $resultA->pluck('id')->toArray();
        $taskBLogIds = $taskB->activityLogs()->pluck('id')->toArray();

        foreach ($taskBLogIds as $logId) {
            expect($ids)->not->toContain($logId);
        }
    });
});
