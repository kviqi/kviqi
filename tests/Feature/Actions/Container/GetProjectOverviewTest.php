<?php

use App\Actions\Container\GetProjectOverview;
use App\Actions\Container\ListProjectActivity;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use App\Models\TaskContainerPlacement;
use App\Models\User;

/**
 * A project with open, active, done and closed statuses, and someone to view it.
 *
 * @return array{container: Container, open: Status, active: Status, done: Status, closed: Status, user: User}
 */
function projectOverviewFixture(): array
{
    $fixture = taskFixture();
    $fixture['container']->update(['type' => 'project']);
    $active = Status::factory()->for($fixture['set'])->active()->create(['sort_order' => 2]);
    $closed = Status::factory()->for($fixture['set'])->closed()->create(['sort_order' => 3]);

    return [...$fixture, 'active' => $active, 'closed' => $closed];
}

describe('GetProjectOverview and ListProjectActivity actions', function (): void {
    it('counts how the project is going and lists what needs attention', function (): void {
        $fixture = projectOverviewFixture();
        $task = fn (Status $status, array $attributes = []) => Task::factory()
            ->for($fixture['container'])
            ->for($status, 'status')
            ->create($attributes);

        $task($fixture['done'], ['due_date' => now()->subDays(3)]);
        $task($fixture['closed']);
        $overdue = $task($fixture['open'], ['title' => 'Overdue', 'due_date' => now()->subDay()]);
        $stuck = $task($fixture['active'], ['title' => 'Stuck', 'updated_at' => now()->subDays(10)]);
        $stuck->assignees()->attach($fixture['user']);
        $task($fixture['open'], ['due_date' => now()->addDays(3)]);
        $task($fixture['active'])->assignees()->attach($fixture['user']);

        $overview = app(GetProjectOverview::class)->handle($fixture['container']);

        expect($overview->task_count)->toBe(6)
            ->and($overview->done_count)->toBe(2)
            ->and($overview->active_count)->toBe(2)
            ->and($overview->overdue_count)->toBe(1)
            ->and($overview->stuck_count)->toBe(1)
            ->and($overview->due_this_week_count)->toBe(1)
            ->and($overview->unassigned_count)->toBe(2)
            ->and(collect($overview->needs_attention->all())->map(fn ($task) => [$task->title, $task->reason])->all())
            ->toBe([['Overdue', 'overdue'], ['Stuck', 'stuck']]);
    });

    it('lists what changed lately on the project\'s tasks, newest first, and nothing from other projects', function (): void {
        $fixture = projectOverviewFixture();
        $actor = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Jonas']);
        $own = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Own']);
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $placed = Task::factory()->for($other['container'])->for($other['open'], 'status')->create(['title' => 'Placed']);
        TaskContainerPlacement::factory()->for($placed)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $elsewhere = Task::factory()->for($other['container'])->for($other['open'], 'status')->create(['title' => 'Elsewhere']);
        $removed = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Removed']);
        // Making a task logs it. Only the logs below should count.
        TaskActivityLog::query()->delete();

        TaskActivityLog::factory()->for($own)->create(['user_id' => $actor->id, 'created_at' => now()->subHours(3)]);
        TaskActivityLog::factory()->statusChanged()->for($own)->create([
            'user_id' => $actor->id,
            'to_status_name' => 'Done',
            'to_status_type' => StatusType::Done->value,
            'created_at' => now()->subHours(2),
        ]);
        TaskComment::factory()->for($placed)->for($actor)->create(['created_at' => now()->subHour()]);
        TaskActivityLog::factory()->for($elsewhere)->create(['created_at' => now()]);
        TaskActivityLog::factory()->containerMoved()->for($own)->create(['created_at' => now()]);
        TaskActivityLog::factory()->for($removed)->create(['created_at' => now()]);
        $removed->delete();

        $activity = collect(app(ListProjectActivity::class)->handle($fixture['container'])->all());

        expect($activity->map(fn ($item) => [$item->kind, $item->subject_label, $item->status_name, $item->actor?->name])->all())
            ->toBe([
                ['commented', 'Placed', null, 'Jonas'],
                ['status_changed', 'Own', 'Done', 'Jonas'],
                ['created', 'Own', null, 'Jonas'],
            ])
            ->and($activity[1]->status_type)->toBe(StatusType::Done);
    });
});
