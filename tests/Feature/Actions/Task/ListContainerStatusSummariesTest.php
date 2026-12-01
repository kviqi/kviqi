<?php

use App\Actions\Task\ListContainerStatusSummaries;
use App\Actions\Task\ListContainerTasks;
use App\Models\Stack;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;

describe('ListContainerStatusSummaries action', function (): void {
    it('aggregates sprint points and estimate minutes by viewed status key', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $viewed = secondaryTaskContainerFixture($stack);

        Task::factory()
            ->for($viewed['container'])
            ->for($viewed['open'], 'status')
            ->create([
                'sprint_points' => 2,
                'time_estimate_minutes' => 120,
            ]);

        $secondaryTask = Task::factory()
            ->for($main['container'])
            ->for($main['open'], 'status')
            ->create([
                'sprint_points' => 5,
                'time_estimate_minutes' => 180,
            ]);

        TaskContainerPlacement::factory()
            ->for($secondaryTask)
            ->for($viewed['container'])
            ->for($viewed['done'], 'status')
            ->create();

        $rows = collect(app(ListContainerTasks::class)->handle($viewed['container'], boardViewer(), false, true)->all());
        $summaries = collect(app(ListContainerStatusSummaries::class)->handle($viewed['container'], $rows)->items())
            ->keyBy('status_key');

        expect($summaries->get($viewed['open']->key)->sprint_points_total)->toBe(2);
        expect($summaries->get($viewed['open']->key)->time_estimate_minutes_total)->toBe(120);
        expect($summaries->get($viewed['done']->key)->sprint_points_total)->toBe(5);
        expect($summaries->get($viewed['done']->key)->time_estimate_minutes_total)->toBe(180);
    });

    it('leaves closed statuses out of points and time totals', function (): void {
        $fixture = taskFixture();
        $closed = Status::factory()->for($fixture['set'])->closed()->create(['sort_order' => 2]);
        Task::factory()->for($fixture['container'])->for($closed, 'status')->create([
            'sprint_points' => 8,
            'time_estimate_minutes' => 240,
        ]);

        $rows = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all());
        $summaries = collect(app(ListContainerStatusSummaries::class)->handle($fixture['container'], $rows)->items())
            ->keyBy('status_key');

        expect($summaries->get($closed->key)->sprint_points_total)->toBe(0);
        expect($summaries->get($closed->key)->time_estimate_minutes_total)->toBe(0);
    });

    it('includes zero-value summaries for statuses with no viewed tasks', function (): void {
        $fixture = taskFixture();
        $active = Status::factory()
            ->for($fixture['set'])
            ->active()
            ->create(['sort_order' => 2]);

        Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create([
                'sprint_points' => 3,
                'time_estimate_minutes' => 90,
            ]);

        $rows = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all());
        $summaries = collect(app(ListContainerStatusSummaries::class)->handle($fixture['container'], $rows)->items())
            ->keyBy('status_key');

        expect($summaries->get($fixture['done']->key)->sprint_points_total)->toBe(0);
        expect($summaries->get($fixture['done']->key)->time_estimate_minutes_total)->toBe(0);
        expect($summaries->get($active->key)->sprint_points_total)->toBe(0);
        expect($summaries->get($active->key)->time_estimate_minutes_total)->toBe(0);
    });

    it('splits 20 hours into 2 days and 4 hours', function (): void {
        $fixture = taskFixture();

        Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create([
                'time_estimate_minutes' => 20 * 60,
            ]);

        $rows = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all());
        $summary = collect(app(ListContainerStatusSummaries::class)->handle($fixture['container'], $rows)->items())
            ->firstWhere('status_key', $fixture['open']->key);

        expect($summary->time_estimate_days_total)->toBe(2);
        expect($summary->time_estimate_hours_total)->toBe(4);
        expect($summary->time_estimate_label)->toBe('2 days 4 hours');
    });

    it('uses ceil on remaining minutes for partial-hour splits', function (): void {
        $fixture = taskFixture();

        Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create([
                'time_estimate_minutes' => 8 * 60 + 1,
            ]);

        $rows = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all());
        $summary = collect(app(ListContainerStatusSummaries::class)->handle($fixture['container'], $rows)->items())
            ->firstWhere('status_key', $fixture['open']->key);

        expect($summary->time_estimate_days_total)->toBe(1);
        expect($summary->time_estimate_hours_total)->toBe(1);
        expect($summary->time_estimate_label)->toBe('1 day 1 hour');
    });
});
