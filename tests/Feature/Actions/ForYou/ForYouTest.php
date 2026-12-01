<?php

use App\Actions\Activity\ArchiveAllActivity;
use App\Actions\Activity\Data\ArchiveAllActivityData;
use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Activity\MarkActivityRead;
use App\Actions\ForYou\CountForYou;
use App\Actions\ForYou\Data\ForYouData;
use App\Actions\ForYou\Data\ListForYouData;
use App\Actions\ForYou\ListForYou;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\Todo\CompleteTodo;
use App\Actions\Todo\DeleteTodo;
use App\Enums\ActivityKind;
use App\Enums\AgentRunStatus;
use App\Enums\ForYouView;
use App\Models\AiTaskAgentState;
use App\Models\Container;
use App\Models\Task;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * The fixture's person assigns Frank to the task and Frank finishes, which gives them a todo and
 * a "finished" line.
 *
 * @param  array<string, mixed>  $fixture
 */
function finishAssignedRun(array $fixture, AgentRunStatus $status = AgentRunStatus::Succeeded): Todo
{
    app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
        'container_public_id' => $fixture['container']->public_id,
        'assignee_emails' => [$fixture['agent']->user->email],
    ]), $fixture['user']);

    finishRun($fixture, $status, 'Postgres it is.');

    return Todo::query()->where('user_id', $fixture['user']->id)->sole();
}

function forYou(User $user, ForYouView $view = ForYouView::Everything, ?string $project = null): ForYouData
{
    return app(ListForYou::class)->handle($user, ListForYouData::from(['view' => $view, 'project' => $project]));
}

/**
 * Tells the fixture's person something on a task, from the fixture's agent.
 *
 * @param  array<string, mixed>  $fixture
 */
function notifyFromAgent(array $fixture, ActivityKind $kind, ?Task $task = null, string $title = 'Frank asks'): void
{
    app(NotifyActivity::class)->handle([$fixture['user']], $fixture['agent']->user, $kind, $task ?? $fixture['task'], $title);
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

describe('ListForYou', function (): void {
    it('shows an agent result as one todo row with its line, not also as an update', function (): void {
        $fixture = agentTaskFixture();
        $todo = finishAssignedRun($fixture);

        $page = forYou($fixture['user']);

        expect($page->updates)->toBe([])
            ->and($page->todos)->toHaveCount(1)
            ->and($page->todos[0]->todo->public_id)->toBe($todo->public_id)
            ->and($page->todos[0]->todo->comment->author_name)->toBe($fixture['agent']->user->name)
            ->and($page->todos[0]->todo->comment->author_is_agent)->toBeTrue()
            ->and($page->todos[0]->todo->comment->body)->toBe('Postgres it is.')
            ->and($page->todos[0]->activity->kind)->toBe(ActivityKind::AgentFinished)
            ->and($page->todos[0]->activity->task_public_id)->toBe($fixture['task']->public_id)
            ->and($page->todos[0]->activity->is_read)->toBeFalse();
    });

    it('lists what waits on the person apart from updates', function (): void {
        $fixture = agentTaskFixture();
        agentWaitsOnPerson($fixture);
        notifyFromAgent($fixture, ActivityKind::AgentQuestion);
        notifyFromAgent($fixture, ActivityKind::AgentPlan, title: 'Frank has a plan');
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Pick a database is done');

        $everything = forYou($fixture['user']);
        $needsYou = forYou($fixture['user'], ForYouView::NeedsYou);

        expect(collect($everything->needs)->pluck('kind')->all())->toEqualCanonicalizing([ActivityKind::AgentQuestion, ActivityKind::AgentPlan])
            ->and(collect($everything->updates)->pluck('kind')->all())->toBe([ActivityKind::TaskDone])
            ->and($needsYou->needs)->toHaveCount(2)
            ->and($needsYou->updates)->toBe([]);
    });

    it('moves an answered question to updates once the agent no longer waits', function (): void {
        $fixture = agentTaskFixture();
        notifyFromAgent($fixture, ActivityKind::AgentQuestion);

        $page = forYou($fixture['user']);

        expect($page->needs)->toBe([])
            ->and(collect($page->updates)->pluck('kind')->all())->toBe([ActivityKind::AgentQuestion]);
    });

    it('keeps only what the person has not opened in Unread', function (): void {
        $fixture = agentTaskFixture();
        finishAssignedRun($fixture);
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Pick a database is done');
        $done = $fixture['user']->notifications()->get()->first(fn ($line) => $line->data['kind'] === ActivityKind::TaskDone->value);
        app(MarkActivityRead::class)->handle($fixture['user'], $done->id);

        $unread = forYou($fixture['user'], ForYouView::Unread);

        expect($unread->todos)->toHaveCount(1)
            ->and($unread->updates)->toBe([]);

        Todo::query()->where('user_id', $fixture['user']->id)->update(['remind_at' => now()->addDay()]);

        expect(forYou($fixture['user'], ForYouView::Unread)->todos)->toHaveCount(1);
    });

    it('lists people\'s and agents\' updates apart, and cleared ones in Cleared', function (): void {
        $fixture = agentTaskFixture();
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Frank moved it');
        $teammate = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Tia']);
        app(NotifyActivity::class)->handle([$fixture['user']], $teammate, ActivityKind::Mentioned, $fixture['task'], 'Tia tagged you');

        $people = forYou($fixture['user'], ForYouView::People);
        $agents = forYou($fixture['user'], ForYouView::Agents);
        app(ArchiveAllActivity::class)->handle($fixture['user'], ArchiveAllActivityData::from([]));

        expect(collect($people->updates)->pluck('title')->all())->toBe(['Tia tagged you'])
            ->and(collect($agents->updates)->pluck('title')->all())->toBe(['Frank moved it'])
            ->and(forYou($fixture['user'], ForYouView::Cleared)->updates)->toHaveCount(2)
            ->and(forYou($fixture['user'])->updates)->toBe([]);
    });

    it('sorts todos into Today, Upcoming, No date and Done', function (): void {
        $fixture = taskFixture();
        $user = $fixture['user'];
        $today = plainTodo($user, ['title' => 'Today', 'todo_date' => now()->toDateString()]);
        plainTodo($user, ['title' => 'Later', 'deadline' => now()->addWeek()->toDateString()]);
        plainTodo($user, ['title' => 'Someday']);
        plainTodo($user, ['title' => 'Snoozed', 'remind_at' => now()->addDay()]);
        plainTodo($user, ['title' => 'Finished', 'completed_at' => now()]);

        $titles = fn (ForYouView $view): array => collect(forYou($user, $view)->todos)->pluck('todo.title')->all();

        expect($titles(ForYouView::Today))->toBe([$today->title])
            ->and($titles(ForYouView::Upcoming))->toBe(['Snoozed'])
            ->and($titles(ForYouView::NoDate))->toBe(['Someday'])
            ->and($titles(ForYouView::Done))->toBe(['Finished'])
            ->and($titles(ForYouView::Everything))->toBe(['Later', 'Today', 'Someday'])
            ->and($titles(ForYouView::People))->toBe([]);
    });

    it('keeps only what is about one project', function (): void {
        $fixture = agentTaskFixture();
        $this->actingAs($fixture['user']);
        finishAssignedRun($fixture);
        $other = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $otherTask = Task::factory()->for($other)->for($fixture['open'], 'status')->create();
        plainTodo($fixture['user'], ['task_id' => $otherTask->id, 'title' => 'Elsewhere']);
        notifyFromAgent($fixture, ActivityKind::TaskDone, task: $otherTask, title: 'Done elsewhere');

        $inProject = forYou($fixture['user'], project: $fixture['container']->public_id);
        $inOther = forYou($fixture['user'], project: $other->public_id);

        expect(collect($inProject->todos)->pluck('todo.task.public_id')->all())->toBe([$fixture['task']->public_id])
            ->and($inProject->updates)->toBe([])
            ->and(collect($inOther->todos)->pluck('todo.title')->all())->toBe(['Elsewhere'])
            ->and(collect($inOther->updates)->pluck('title')->all())->toBe(['Done elsewhere']);
    });
});

describe('A todo and its line', function (): void {
    it('clears the line when the todo is done', function (): void {
        $fixture = agentTaskFixture();
        $todo = finishAssignedRun($fixture);

        app(CompleteTodo::class)->handle($todo);

        $line = $fixture['user']->notifications()->sole();
        expect($line->archived_at)->not->toBeNull()
            ->and($line->read_at)->not->toBeNull()
            ->and($fixture['user']->unreadNotifications()->count())->toBe(0)
            ->and(forYou($fixture['user'])->updates)->toBe([])
            ->and(forYou($fixture['user'], ForYouView::Cleared)->updates)->toBe([]);
    });

    it('clears the line when the todo is deleted, so it does not come back as an update', function (): void {
        $fixture = agentTaskFixture();
        $todo = finishAssignedRun($fixture, AgentRunStatus::Failed);

        app(DeleteTodo::class)->handle($todo);

        expect(forYou($fixture['user'])->updates)->toBe([])
            ->and($fixture['user']->notifications()->sole()->archived_at)->not->toBeNull();
    });
});

describe('MarkActivityRead', function (): void {
    it('marks one line read, and only its owner can', function (): void {
        $fixture = agentTaskFixture();
        notifyFromAgent($fixture, ActivityKind::AgentQuestion);
        $line = $fixture['user']->notifications()->sole();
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
        agentWaitsOnPerson($fixture);
        notifyFromAgent($fixture, ActivityKind::AgentQuestion, title: 'Keep me');
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Clear me');
        $clearMe = $fixture['user']->notifications()->get()->first(fn ($line) => $line->data['title'] === 'Clear me');

        app(ArchiveAllActivity::class)->handle($fixture['user'], ArchiveAllActivityData::from(['ids' => [$clearMe->id]]));

        expect(collect(forYou($fixture['user'])->needs)->pluck('title')->all())->toBe(['Keep me'])
            ->and(forYou($fixture['user'])->updates)->toBe([]);
    });
});

describe('CountForYou', function (): void {
    it('counts each view and the projects with open todos', function (): void {
        $fixture = agentTaskFixture();
        finishAssignedRun($fixture);
        agentWaitsOnPerson($fixture);
        notifyFromAgent($fixture, ActivityKind::AgentQuestion);
        notifyFromAgent($fixture, ActivityKind::TaskDone, title: 'Done');
        plainTodo($fixture['user'], ['todo_date' => now()->toDateString()]);
        plainTodo($fixture['user'], ['remind_at' => now()->addDay()]);

        $counts = app(CountForYou::class)->handle($fixture['user']);

        expect($counts->needs_you)->toBe(1)
            ->and($counts->todos)->toBe(2)
            ->and($counts->everything)->toBe(4)
            ->and($counts->today)->toBe(1)
            ->and($counts->upcoming)->toBe(1)
            ->and($counts->no_date)->toBe(1)
            ->and($counts->agents)->toBe(1)
            ->and($counts->people)->toBe(0)
            ->and($counts->projects)->toHaveCount(1)
            ->and($counts->projects[0]->public_id)->toBe($fixture['container']->public_id)
            ->and($counts->projects[0]->count)->toBe(1);
    });
});
