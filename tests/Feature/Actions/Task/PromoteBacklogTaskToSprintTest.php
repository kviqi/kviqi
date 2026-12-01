<?php

use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\Task\Data\PromoteBacklogTaskData;
use App\Actions\Task\PromoteBacklogTaskToSprint;
use App\Models\SprintSeries;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

describe('PromoteBacklogTaskToSprint action', function (): void {
    beforeEach(function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));
    });

    afterEach(function (): void {
        Date::setTestNow();
    });

    it('leaves no secondary placement in the sprint for the promoted task or its subtasks', function (): void {
        $fixture = sprintSeriesFixture();
        $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
            'name' => 'Promote '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => 'Sprint 1',
        ]));
        $series = SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();
        $backlog = $series->backlogContainer;
        $sprint = $series->latestSprint;

        $task = Task::factory()->for($backlog)->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($backlog)->for($fixture['open'], 'status')->create(['parent_task_id' => $task->id]);
        TaskContainerPlacement::factory()->for($task)->for($sprint)->for($fixture['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($subtask)->for($sprint)->for($fixture['open'], 'status')->create();

        $result = app(PromoteBacklogTaskToSprint::class)->handle($task, PromoteBacklogTaskData::from(['target' => 'current']), $fixture['member']);

        expect($result->target_sprint->public_id)->toBe($sprint->public_id);
        expect($task->fresh()->container_id)->toBe($sprint->id);
        expect($subtask->fresh()->container_id)->toBe($sprint->id);
        expect(TaskContainerPlacement::where('container_id', $sprint->id)->exists())->toBeFalse();
        expect($result->task->secondary_placements)->toHaveCount(0);
    });
});
