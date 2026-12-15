<?php

use App\Actions\Activity\ArchiveActivityGroup;
use App\Actions\Activity\ArchiveAllActivity;
use App\Actions\Activity\Data\ArchiveAllActivityData;
use App\Actions\Activity\Data\RemindActivityGroupData;
use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Activity\MarkActivityGroupRead;
use App\Actions\Activity\MarkActivityGroupUnread;
use App\Actions\Activity\MarkActivityRead;
use App\Actions\Activity\MarkAllActivityRead;
use App\Actions\Activity\RemindActivityGroup;
use App\Actions\Activity\RestoreActivityGroup;
use App\Actions\ForYou\CountForYou;
use App\Actions\ForYou\Data\ForYouData;
use App\Actions\ForYou\Data\ListForYouData;
use App\Actions\ForYou\Helpers\LoadForYouGroups;
use App\Actions\ForYou\ListForYou;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\Todo\CompleteTodo;
use App\Enums\ActivityKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Enums\ForYouView;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\MarkNotificationRead;
use App\Mcp\Tools\Personal\RemindMeLater;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Container;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\ValidationException;

/**
 * The fixture's person assigns Frank to the task and Frank finishes, which tells them with a
 * "finished" line.
 *
 * @param  array<string, mixed>  $fixture
 */
function finishAssignedRun(array $fixture, AgentRunStatus $status = AgentRunStatus::Succeeded): void
{
    app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
        'container_public_id' => $fixture['container']->public_id,
        'assignee_emails' => [$fixture['agent']->user->email],
    ]), $fixture['user']);

    finishRun($fixture, $status, 'Postgres it is.');
}

function forYou(User $user, ForYouView $view = ForYouView::Inbox, ?string $project = null): ForYouData
{
    return app(ListForYou::class)->handle($user, ListForYouData::from(['view' => $view, 'project' => $project]));
}

/**
 * Tells the fixture's person something on a task, from the fixture's agent.
 *
 * @param  array<string, mixed>  $fixture
 */
function notifyFromAgent(array $fixture, ActivityKind $kind, ?Task $task = null, string $title = 'Frank asks', ?int $todoId = null): DatabaseNotification
{
    $existing = $fixture['user']->notifications()->pluck('id');

    app(NotifyActivity::class)->handle([$fixture['user']], $fixture['agent']->user, $kind, $task ?? $fixture['task'], $title, todoId: $todoId);

    return $fixture['user']->notifications()->whereNotIn('id', $existing)->sole();
}

/**
 * The fixture's agent waits on the fixture's person on its task, as it does after asking or planning.
 *
 * @param  array<string, mixed>  $fixture
 */
function agentWaitsOnPerson(array $fixture): void
{
    AiTaskAgentState::factory()->create([
        'task_id' => $fixture['task']->id,
        'agent_id' => $fixture['agent']->id,
        'waiting_for_user_id' => $fixture['user']->id,
    ]);
}

/**
 * A todo with only the dates given, since the factory picks some at random.
 *
 * @param  array<string, mixed>  $attributes
 */
function plainTodo(User $user, array $attributes): Todo
{
    return Todo::factory()->for($user)->create([...['deadline' => null, 'todo_date' => null], ...$attributes]);
}

/**
 * Another task in the fixture's project.
 *
 * @param  array<string, mixed>  $fixture
 */
function otherTask(array $fixture, ?Container $container = null): Task
{
    return Task::factory()->for($container ?? $fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Write the docs']);
}

describe('ListForYou', function (): void {
    it('shows every line about a task as one inbox row, newest change first, with the agent\'s result', function (): void {
        $fixture = agentTaskFixture();
        finishAssignedRun($fixture);
        $this->travel(1)->minutes();
        $teammate = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Tia']);
        app(NotifyActivity::class)->handle([$fixture['user']], $teammate, ActivityKind::Mentioned, $fixture['task'], 'Tia tagged you');
        $this->travel(1)->minutes();
        notifyFromAgent($fixture, ActivityKind::TaskDone, task: otherTask($fixture), title: 'Docs are done');

        $groups = forYou($fixture['user'])->groups;

        expect($groups)->toHaveCount(2)
            ->and($groups[0]->lines[0]->title)->toBe('Docs are done')
            ->and($groups[1]->task->public_id)->toBe($fixture['task']->public_id)
            ->and(collect($groups[1]->lines)->pluck('title')->all())->toBe(['Tia tagged you', 'Frank finished Pick a database'])
            ->and($groups[1]->key)->toBe($groups[1]->lines[0]->id)
            ->and($groups[1]->unread_count)->toBe(2)
            ->and($groups[1]->result->body)->toBe('Postgres it is.')
            ->and($groups[1]->result->author_is_agent)->toBeTrue()
            ->and($groups[1]->needs_you)->toBeFalse()
            ->and($groups[1]->remind_at)->toBeNull();
    });

    it('says a row needs the person only while the agent waits on them', function (): void {
        $fixture = agentTaskFixture();
        notifyFromAgent($fixture, ActivityKind::AgentQuestion);

        expect(forYou($fixture['user'])->groups[0]->needs_you)->toBeFalse();

        agentWaitsOnPerson($fixture);

        expect(forYou($fixture['user'])->groups[0]->needs_you)->toBeTrue();
    });

    it('keeps the person\'s own todos apart, in Todos, Later and Done', function (): void {
        $fixture = taskFixture();
        $user = $fixture['user'];
        plainTodo($user, ['title' => 'Soon', 'deadline' => now()->addDay()->toDateString()]);
        plainTodo($user, ['title' => 'Someday']);
        plainTodo($user, ['title' => 'Snoozed', 'remind_at' => now()->addDay()]);
        plainTodo($user, ['title' => 'Finished', 'completed_at' => now()]);

        $titles = fn (ForYouView $view): array => collect(forYou($user, $view)->todos)->pluck('title')->all();

        expect($titles(ForYouView::Todos))->toBe(['Soon', 'Someday'])
            ->and($titles(ForYouView::Later))->toBe(['Snoozed'])
            ->and($titles(ForYouView::Done))->toBe(['Finished'])
            ->and($titles(ForYouView::Inbox))->toBe([]);
    });

    it('keeps only what is about one project', function (): void {
        $fixture = agentTaskFixture();
        $other = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Done here');
        notifyFromAgent($fixture, ActivityKind::TaskDone, task: otherTask($fixture, $other), title: 'Done elsewhere');

        $titles = fn (string $project): array => collect(forYou($fixture['user'], project: $project)->groups)->pluck('lines.0.title')->all();

        expect($titles($fixture['container']->public_id))->toBe(['Done here'])
            ->and($titles($other->public_id))->toBe(['Done elsewhere']);
    });

    it('keeps a new row older than the newest hundred in a full inbox, so New shows what the badge counts', function (): void {
        $fixture = agentTaskFixture();
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Old and new');
        $this->travel(1)->minutes();
        foreach (range(1, LoadForYouGroups::LIMIT) as $number) {
            $fixture['user']->notify(new ActivityNotification(ActivityKind::Mentioned, "Read {$number}", 'Seen', '/tasks/x', 'Tia'));
        }
        $fixture['user']->notifications()->where('data', 'like', '%Read %')->update(['read_at' => now()]);

        $groups = collect(forYou($fixture['user'])->groups);

        expect($groups)->toHaveCount(LoadForYouGroups::LIMIT + 1)
            ->and($groups->last()->lines[0]->title)->toBe('Old and new')
            ->and($groups->last()->unread_count)->toBe(1)
            ->and(app(CountForYou::class)->countNew($fixture['user']))->toBe(1);
    });

    it('opens the lists the page had before at the list they became', function (string $earlier, ForYouView $now): void {
        expect(ListForYouData::validateAndCreate(['view' => $earlier])->view)->toBe($now);
    })->with([
        ['everything', ForYouView::Inbox],
        ['unread', ForYouView::Inbox],
        ['upcoming', ForYouView::Later],
        ['no_date', ForYouView::Todos],
        ['cleared', ForYouView::Done],
    ]);
});

describe('A For you row', function (): void {
    it('stays in the inbox once read, and can be marked new again', function (): void {
        $fixture = agentTaskFixture();
        notifyFromAgent($fixture, ActivityKind::AgentQuestion, title: 'First');
        $this->travel(1)->seconds();
        $newest = notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Second');

        app(MarkActivityGroupRead::class)->handle($fixture['user'], $newest->id);
        $read = forYou($fixture['user'])->groups;
        app(MarkActivityGroupUnread::class)->handle($fixture['user'], $newest->id);

        expect($read)->toHaveCount(1)
            ->and($read[0]->unread_count)->toBe(0)
            ->and(forYou($fixture['user'])->groups[0]->unread_count)->toBe(1)
            ->and($newest->fresh()->read_at)->toBeNull();
    });

    it('moves to Done with its todo when marked done, and reopens that todo when restored', function (): void {
        $fixture = agentTaskFixture();
        $openTodo = plainTodo($fixture['user'], ['task_id' => $fixture['task']->id]);
        $line = notifyFromAgent($fixture, ActivityKind::AgentFinished, todoId: $openTodo->id);
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Done');

        app(ArchiveActivityGroup::class)->handle($fixture['user'], $line->id);

        expect(forYou($fixture['user'])->groups)->toBe([])
            ->and(forYou($fixture['user'], ForYouView::Done)->groups[0]->lines)->toHaveCount(2)
            ->and($openTodo->fresh()->completed_at)->not->toBeNull()
            ->and($fixture['user']->unreadNotifications()->count())->toBe(0);

        app(RestoreActivityGroup::class)->handle($fixture['user'], $line->id);

        expect(forYou($fixture['user'])->groups[0]->unread_count)->toBe(0)
            ->and(forYou($fixture['user'], ForYouView::Done)->groups)->toBe([])
            ->and($openTodo->fresh()->completed_at)->toBeNull();

        $secondTask = otherTask($fixture);
        $alreadyDoneTodo = plainTodo($fixture['user'], ['task_id' => $secondTask->id, 'completed_at' => now()->subHour()]);
        $secondLine = notifyFromAgent($fixture, ActivityKind::TaskDone, task: $secondTask, title: 'Already done', todoId: $alreadyDoneTodo->id);

        app(ArchiveActivityGroup::class)->handle($fixture['user'], $secondLine->id);
        app(RestoreActivityGroup::class)->handle($fixture['user'], $secondLine->id);

        expect($alreadyDoneTodo->fresh()->completed_at)->not->toBeNull();
    });

    it('waits under Later until its time, then comes back to the inbox as new', function (): void {
        $fixture = agentTaskFixture();
        $line = notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Done');
        app(MarkActivityGroupRead::class)->handle($fixture['user'], $line->id);

        app(RemindActivityGroup::class)->handle($fixture['user'], $line->id, RemindActivityGroupData::from(['remind_at' => now()->addDay()->toIso8601String()]));

        $later = forYou($fixture['user'], ForYouView::Later)->groups;
        expect(forYou($fixture['user'])->groups)->toBe([])
            ->and($later)->toHaveCount(1)
            ->and($later[0]->remind_at)->not->toBeNull()
            ->and(app(CountForYou::class)->countNew($fixture['user']))->toBe(0);

        $this->travel(2)->days();

        expect(forYou($fixture['user'])->groups[0]->unread_count)->toBe(1)
            ->and(forYou($fixture['user'], ForYouView::Later)->groups)->toBe([])
            ->and(app(CountForYou::class)->countNew($fixture['user']))->toBe(1);
    });

    it('tells an open page when the next task or todo put off comes back', function (): void {
        $fixture = agentTaskFixture();
        $line = notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Done');
        $nextReminderAt = fn (): ?string => app(CountForYou::class)->handle($fixture['user'])->next_reminder_at;

        expect($nextReminderAt())->toBeNull();

        app(RemindActivityGroup::class)->handle($fixture['user'], $line->id, RemindActivityGroupData::from(['remind_at' => now()->addDay()->toIso8601String()]));
        $todoBack = now()->addHours(2)->startOfSecond();
        plainTodo($fixture['user'], ['remind_at' => $todoBack]);

        expect($nextReminderAt())->toBe($todoBack->toIso8601String());

        $this->travel(3)->hours();

        expect($nextReminderAt())->toBe(now()->subHours(3)->addDay()->startOfSecond()->toIso8601String());
    });

    it('comes back from Later sooner when something new happens on its task, or when brought back', function (): void {
        $fixture = agentTaskFixture();
        $line = notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Done');
        $remind = fn (?string $at) => app(RemindActivityGroup::class)->handle($fixture['user'], $line->id, RemindActivityGroupData::from(['remind_at' => $at]));

        $remind(now()->addDay()->toIso8601String());
        notifyFromAgent($fixture, ActivityKind::Replied, title: 'Frank replied');

        expect(forYou($fixture['user'])->groups[0]->lines)->toHaveCount(2);

        app(ArchiveActivityGroup::class)->handle($fixture['user'], $line->id);
        $fresh = notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Again');
        app(RemindActivityGroup::class)->handle($fixture['user'], $fresh->id, RemindActivityGroupData::from(['remind_at' => now()->addDay()->toIso8601String()]));
        app(RemindActivityGroup::class)->handle($fixture['user'], $fresh->id, RemindActivityGroupData::from(['remind_at' => null]));

        expect(collect(forYou($fixture['user'])->groups)->pluck('lines.0.title')->all())->toBe(['Again']);
    });

    it('only takes a time ahead', function (): void {
        expect(fn () => RemindActivityGroupData::validateAndCreate(['remind_at' => now()->subHour()->toIso8601String()]))
            ->toThrow(ValidationException::class);
    });

    it('can only be changed by the person it is for', function (string $action): void {
        $fixture = agentTaskFixture();
        $line = notifyFromAgent($fixture, ActivityKind::TaskDone);
        $stranger = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect(fn () => app($action)->handle($stranger, $line->id))->toThrow(ModelNotFoundException::class)
            ->and($line->fresh()->read_at)->toBeNull()
            ->and($line->fresh()->archived_at)->toBeNull();
    })->with([MarkActivityGroupRead::class, ArchiveActivityGroup::class, RestoreActivityGroup::class, MarkActivityGroupUnread::class]);
});

describe('A todo and its line', function (): void {
    it('clears the line when the todo is done', function (): void {
        $fixture = agentTaskFixture();
        $todo = plainTodo($fixture['user'], ['task_id' => $fixture['task']->id]);
        $line = notifyFromAgent($fixture, ActivityKind::AgentFinished, todoId: $todo->id);

        app(CompleteTodo::class)->handle($todo);

        expect($line->fresh()->archived_at)->not->toBeNull()
            ->and($line->fresh()->read_at)->not->toBeNull()
            ->and(forYou($fixture['user'])->groups)->toBe([]);
    });
});

describe('MarkActivityRead', function (): void {
    it('marks one line read, and only its owner can', function (): void {
        $fixture = agentTaskFixture();
        $line = notifyFromAgent($fixture, ActivityKind::AgentQuestion);
        $stranger = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect(fn () => app(MarkActivityRead::class)->handle($stranger, $line->id))->toThrow(ModelNotFoundException::class);

        app(MarkActivityRead::class)->handle($fixture['user'], $line->id);

        expect($line->fresh()->read_at)->not->toBeNull()
            ->and($line->fresh()->archived_at)->toBeNull();
    });
});

describe('ArchiveAllActivity', function (): void {
    it('clears only the lines named', function (): void {
        $fixture = agentTaskFixture();
        notifyFromAgent($fixture, ActivityKind::AgentQuestion, title: 'Keep me');
        $clearMe = notifyFromAgent($fixture, ActivityKind::TaskDone, task: otherTask($fixture), title: 'Clear me');

        app(ArchiveAllActivity::class)->handle($fixture['user'], ArchiveAllActivityData::from(['ids' => [$clearMe->id]]));

        expect(collect(forYou($fixture['user'])->groups)->pluck('lines.0.title')->all())->toBe(['Keep me']);
    });
});

describe('CountForYou', function (): void {
    it('counts a task once however many lines it has, and the projects in the inbox', function (): void {
        $fixture = agentTaskFixture();
        finishAssignedRun($fixture);
        notifyFromAgent($fixture, ActivityKind::Replied, title: 'Frank replied');
        $read = notifyFromAgent($fixture, ActivityKind::TaskDone, task: otherTask($fixture), title: 'Docs are done');
        app(MarkActivityGroupRead::class)->handle($fixture['user'], $read->id);
        $snoozed = notifyFromAgent($fixture, ActivityKind::TaskDone, task: otherTask($fixture), title: 'Later');
        app(RemindActivityGroup::class)->handle($fixture['user'], $snoozed->id, RemindActivityGroupData::from(['remind_at' => now()->addDay()->toIso8601String()]));
        plainTodo($fixture['user'], ['todo_date' => now()->toDateString()]);
        plainTodo($fixture['user'], ['remind_at' => now()->addDay()]);

        $counts = app(CountForYou::class)->handle($fixture['user']);

        expect($counts->inbox)->toBe(2)
            ->and($counts->inbox_new)->toBe(1)
            ->and(app(CountForYou::class)->countNew($fixture['user']))->toBe(1)
            ->and($counts->later)->toBe(2)
            ->and($counts->todos)->toBe(1)
            ->and($counts->projects)->toHaveCount(1)
            ->and($counts->projects[0]->public_id)->toBe($fixture['container']->public_id)
            ->and($counts->projects[0]->count)->toBe(2);
    });

    it('hides agent results, needs_you and inaccessible projects from guests and removed members', function (): void {
        $fixture = agentTaskFixture();
        $visible = $fixture['container'];
        $visible->update(['visibility' => ContainerVisibility::Invited]);
        $hidden = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'visibility' => ContainerVisibility::Invited,
            'name' => 'Secret project',
        ]);
        $hiddenTask = otherTask($fixture, $hidden);

        $guest = User::factory()->guest()->create(['stack_id' => $fixture['stack']->id]);
        $visible->users()->attach($guest->id);
        $hidden->users()->attach($guest->id);

        finishAssignedRun($fixture);
        AiTaskAgentState::factory()->create([
            'task_id' => $fixture['task']->id,
            'agent_id' => $fixture['agent']->id,
            'waiting_for_user_id' => $guest->id,
        ]);

        app(NotifyActivity::class)->handle([$guest], $fixture['user'], ActivityKind::Mentioned, $fixture['task'], 'Visible task');
        app(NotifyActivity::class)->handle([$guest], $fixture['user'], ActivityKind::Mentioned, $hiddenTask, 'Old hidden task');

        // Revoke access to the second project after the notification was delivered.
        $hidden->users()->detach($guest->id);

        $groups = collect(forYou($guest)->groups)->keyBy(fn ($group): string => $group->lines[0]->title);
        $counts = app(CountForYou::class)->handle($guest);

        expect($groups->get('Visible task')->task?->public_id)->toBe($fixture['task']->public_id)
            ->and($groups->get('Visible task')->result)->toBeNull()
            ->and($groups->get('Visible task')->needs_you)->toBeFalse()
            ->and($groups->get('Old hidden task')->task)->toBeNull()
            ->and($groups->get('Old hidden task')->result)->toBeNull()
            ->and(forYou($guest, project: $hidden->public_id)->groups)->toBe([])
            ->and(collect($counts->projects)->pluck('public_id')->all())->toBe([$visible->public_id]);

        $lineId = $groups->get('Visible task')->key;

        PersonalServer::actingAs($guest)
            ->tool(MarkNotificationRead::class, ['notification' => $lineId])
            ->assertOk();

        PersonalServer::actingAs($guest)
            ->tool(RemindMeLater::class, ['notification' => $lineId, 'remind_at' => now()->addDay()->toIso8601String()])
            ->assertOk();

        expect(forYou($guest, ForYouView::Later)->groups)->toHaveCount(1);
    });

    it('keeps future reminders unread when marking the inbox all read', function (): void {
        $fixture = agentTaskFixture();
        $snoozed = notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Snoozed');
        app(RemindActivityGroup::class)->handle(
            $fixture['user'],
            $snoozed->id,
            RemindActivityGroupData::from(['remind_at' => now()->addDay()->toIso8601String()]),
        );
        notifyFromAgent($fixture, ActivityKind::TaskDone, task: otherTask($fixture), title: 'In inbox');

        app(MarkAllActivityRead::class)->handle($fixture['user']);

        expect(forYou($fixture['user'])->groups[0]->unread_count)->toBe(0)
            ->and($snoozed->fresh()->read_at)->toBeNull();

        $this->travel(2)->days();

        $afterDue = collect(forYou($fixture['user'])->groups)->keyBy(fn ($group): string => $group->lines[0]->title);

        expect($afterDue->get('Snoozed')->unread_count)->toBe(1)
            ->and($afterDue->get('In inbox')->unread_count)->toBe(0);
    });

    it('caps loaded lines per task group while keeping exact unread counts and pending questions', function (): void {
        $fixture = agentTaskFixture();
        $question = notifyFromAgent($fixture, ActivityKind::AgentQuestion, title: 'Which database?');
        agentWaitsOnPerson($fixture);
        $this->travel(1)->seconds();

        $newerCount = LoadForYouGroups::LINES_PER_GROUP + 5;

        for ($i = 1; $i <= $newerCount; $i++) {
            notifyFromAgent($fixture, ActivityKind::Replied, title: "Update {$i}");
            $this->travel(1)->seconds();
        }

        $group = forYou($fixture['user'])->groups[0];

        expect($group->lines)->toHaveCount(LoadForYouGroups::LINES_PER_GROUP + 1)
            ->and($group->lines[0]->title)->toBe("Update {$newerCount}")
            ->and(collect($group->lines)->pluck('id')->all())->toContain($question->id)
            ->and($group->needs_you)->toBeTrue()
            ->and($group->unread_count)->toBe($newerCount + 1);
    });

    it('completes only automatic run-result todos in the migration, leaving user-created plan todos open', function (): void {
        $fixture = agentTaskFixture();
        $workComment = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['agent']->user_id]);
        $planComment = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['agent']->user_id]);

        AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'task_id' => $fixture['task']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'purpose' => AgentRunPurpose::Work,
            'status' => AgentRunStatus::Succeeded,
            'result_comment_id' => $workComment->id,
        ]);
        AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'task_id' => $fixture['task']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'purpose' => AgentRunPurpose::Plan,
            'status' => AgentRunStatus::Succeeded,
            'result_comment_id' => $planComment->id,
        ]);

        $autoTodo = plainTodo($fixture['user'], [
            'task_id' => $fixture['task']->id,
            'task_comment_id' => $workComment->id,
            'title' => "{$fixture['agent']->name} on: {$fixture['task']->title}",
        ]);
        $userPlanTodo = plainTodo($fixture['user'], [
            'task_id' => $fixture['task']->id,
            'task_comment_id' => $planComment->id,
            'title' => 'Follow up on plan step 2',
        ]);

        $migration = require database_path('migrations/2026_12_14_190100_complete_agent_run_result_todos.php');
        $migration->up();

        expect($autoTodo->fresh()->completed_at)->not->toBeNull()
            ->and($userPlanTodo->fresh()->completed_at)->toBeNull();
    });
});
