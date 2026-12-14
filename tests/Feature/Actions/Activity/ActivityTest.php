<?php

use App\Actions\Activity\ArchiveActivity;
use App\Actions\Activity\ArchiveAllActivity;
use App\Actions\Activity\Data\ArchiveAllActivityData;
use App\Actions\Activity\ListActivity;
use App\Actions\Activity\MarkAllActivityRead;
use App\Actions\Activity\OpenActivity;
use App\Actions\Activity\RestoreActivity;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\ActivityKind;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Events\UserNotified;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A task with its author and a teammate who can see it.
 *
 * @return array<string, mixed>
 */
function activityFixture(): array
{
    $fixture = taskFixture();
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Ship the beta']);
    $fixture['teammate'] = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Tia Teammate']);
    $fixture['container']->users()->attach([$fixture['user']->id, $fixture['teammate']->id]);

    return $fixture;
}

/**
 * The kinds in a person's activity list, sorted, since lines made in the same second tie.
 *
 * @return list<string>
 */
function activityKindsOf(User $user): array
{
    return app(ListActivity::class)->handle($user)->map(fn ($activity): string => $activity->kind->value)->sort()->values()->all();
}

/**
 * @param  array<string, mixed>  $fixture
 */
function commentForActivity(array $fixture, User $author, string $body, ?string $parentPublicId = null, array $mentionedEmails = []): string
{
    return app(CreateTaskComment::class)->handle($author, $fixture['task'], CreateTaskCommentData::from([
        'body' => $body,
        'parent_public_id' => $parentPublicId,
        'mentioned_user_emails' => $mentionedEmails,
    ]))->public_id;
}

describe('activity', function (): void {
    beforeEach(fn () => Event::fake([UserNotified::class]));

    it('tells a person they were assigned, but not the one who assigned them', function (): void {
        $fixture = activityFixture();

        app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$fixture['teammate']->email, $fixture['user']->email],
        ]), $fixture['user']);

        expect(activityKindsOf($fixture['teammate']))->toBe([ActivityKind::Assigned->value])
            ->and(activityKindsOf($fixture['user']))->toBe([]);
        Event::assertDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->userId === $fixture['teammate']->id
            && $event->url === '/tasks/'.$fixture['task']->public_id);
    });

    it('tells people tagged in a comment, and the thread about a reply, once each', function (): void {
        $fixture = activityFixture();
        $third = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($third->id);

        $root = commentForActivity($fixture, $fixture['teammate'], 'Who takes this?');
        commentForActivity($fixture, $third, 'Not me', $root);
        commentForActivity($fixture, $fixture['user'], 'Tia, you?', $root, [$fixture['teammate']->email]);

        expect(activityKindsOf($fixture['teammate']))->toBe([ActivityKind::Mentioned->value, ActivityKind::Replied->value])
            ->and(activityKindsOf($third))->toBe([ActivityKind::Replied->value])
            ->and(activityKindsOf($fixture['user']))->toBe([]);
    });

    it('tells the people a group tag in a comment reaches', function (string $tag, string $group): void {
        $fixture = activityFixture();
        $assignee = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $watcher = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach([$assignee->id, $watcher->id]);
        $fixture['task']->assignees()->attach($assignee->id);
        $fixture['task']->stakeholders()->attach($watcher->id);

        commentForActivity($fixture, $fixture['user'], "{$tag} please take a look");

        $told = collect([$fixture['teammate'], $assignee, $watcher, $outsider])
            ->filter(fn (User $person): bool => activityKindsOf($person) === [ActivityKind::Mentioned->value])
            ->pluck('id')
            ->sort()
            ->values()
            ->all();
        $expected = match ($group) {
            'everyone' => [$fixture['teammate']->id, $assignee->id, $watcher->id],
            'assignees' => [$assignee->id],
            'watchers' => [$watcher->id],
        };

        expect($told)->toBe(collect($expected)->sort()->values()->all())
            ->and(activityKindsOf($fixture['user']))->toBe([]);
        Event::assertDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->title === "{$fixture['user']->name} mentioned {$tag} on Ship the beta");
    })->with([
        'everyone' => ['@everyone', 'everyone'],
        'assignees' => ['@assignees', 'assignees'],
        'watchers' => ['@watchers', 'watchers'],
    ]);

    it('tells the whole stack about @everyone on a container the stack can see', function (): void {
        $fixture = activityFixture();
        $fixture['container']->update(['visibility' => ContainerVisibility::Stack]);
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        commentForActivity($fixture, $fixture['user'], '@everyone heads up');

        expect(activityKindsOf($colleague))->toBe([ActivityKind::Mentioned->value])
            ->and(activityKindsOf($fixture['teammate']))->toBe([ActivityKind::Mentioned->value]);
    });

    it('tells each person once when everyone and a smaller group are tagged on a stack-visible container', function (): void {
        $fixture = activityFixture();
        $fixture['container']->update(['visibility' => ContainerVisibility::Stack]);
        $assignee = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $watcher = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['task']->assignees()->attach($assignee->id);
        $fixture['task']->stakeholders()->attach([$assignee->id, $watcher->id]);

        commentForActivity($fixture, $fixture['user'], '@everyone @assignees @watchers');

        expect(activityKindsOf($assignee))->toBe([ActivityKind::Mentioned->value])
            ->and($assignee->notifications()->count())->toBe(1)
            ->and(activityKindsOf($watcher))->toBe([ActivityKind::Mentioned->value])
            ->and($watcher->notifications()->count())->toBe(1)
            ->and(activityKindsOf($colleague))->toBe([ActivityKind::Mentioned->value])
            ->and(activityKindsOf($fixture['teammate']))->toBe([ActivityKind::Mentioned->value])
            ->and(activityKindsOf($fixture['user']))->toBe([]);
        Event::assertDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->userId === $assignee->id
            && $event->title === "{$fixture['user']->name} mentioned @everyone, @assignees, @watchers on Ship the beta");
    });

    it('does not notify or start an agent that a group tag reaches', function (): void {
        $fixture = agentTaskFixture();
        $person = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['task']->container->users()->attach($person->id);
        $fixture['task']->assignees()->attach([$fixture['agent']->user->id, $person->id]);

        commentForActivity($fixture, $fixture['user'], '@assignees please look');

        expect(activityKindsOf($person))->toBe([ActivityKind::Mentioned->value])
            ->and(activityKindsOf($fixture['agent']->user))->toBe([])
            ->and(AiRun::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });

    it('tells a person tagged by name and by group once, and not again as a reply', function (): void {
        $fixture = activityFixture();
        $fixture['task']->assignees()->attach($fixture['teammate']->id);

        $root = commentForActivity($fixture, $fixture['teammate'], 'Who takes this?');
        commentForActivity($fixture, $fixture['user'], 'Tia Teammate, @assignees?', $root, [$fixture['teammate']->email]);

        expect(activityKindsOf($fixture['teammate']))->toBe([ActivityKind::Mentioned->value]);
    });

    it('takes @channel as no group on a task comment', function (): void {
        $fixture = activityFixture();

        commentForActivity($fixture, $fixture['user'], '@channel heads up');

        expect(activityKindsOf($fixture['teammate']))->toBe([]);
    });

    it('tells stakeholders when the task is done', function (): void {
        $fixture = activityFixture();
        $fixture['task']->stakeholders()->attach($fixture['teammate']->id);

        app(ChangeTaskStatus::class)->handle($fixture['task'], ChangeTaskStatusData::from(['status_key' => $fixture['done']->key]), $fixture['user']);
        app(ChangeTaskStatus::class)->handle($fixture['task']->fresh(), ChangeTaskStatusData::from(['status_key' => $fixture['done']->key]), $fixture['user']);

        expect(activityKindsOf($fixture['teammate']))->toBe([ActivityKind::TaskDone->value]);
    });

    it('tells the person who assigned an agent when it finishes', function (): void {
        $fixture = agentTaskFixture();
        app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$fixture['agent']->user->email],
        ]), $fixture['user']);

        finishRun($fixture, AgentRunStatus::Failed, 'Could not reach the database.');

        $activity = app(ListActivity::class)->handle($fixture['user'])->sole();
        expect($activity->kind)->toBe(ActivityKind::AgentFailed)
            ->and($activity->title)->toBe("Frank couldn't finish Pick a database");
    });

    it('marks a line read when it is opened, and only its owner can open it', function (): void {
        $fixture = activityFixture();
        $fixture['task']->stakeholders()->attach($fixture['teammate']->id);
        app(ChangeTaskStatus::class)->handle($fixture['task'], ChangeTaskStatusData::from(['status_key' => $fixture['done']->key]), $fixture['user']);
        $id = app(ListActivity::class)->handle($fixture['teammate'])->sole()->id;

        expect(fn () => app(OpenActivity::class)->handle($fixture['user'], $id))->toThrow(ModelNotFoundException::class);
        expect(app(OpenActivity::class)->handle($fixture['teammate'], $id))->toBe('/tasks/'.$fixture['task']->public_id)
            ->and(app(ListActivity::class)->handle($fixture['teammate'])->sole()->is_read)->toBeTrue();
    });

    it('marks everything read', function (): void {
        $fixture = activityFixture();
        commentForActivity($fixture, $fixture['user'], 'Tia, look', mentionedEmails: [$fixture['teammate']->email]);

        app(MarkAllActivityRead::class)->handle($fixture['teammate']);

        expect($fixture['teammate']->unreadNotifications()->count())->toBe(0);
    });

    it('lists what agents caused apart from what people did', function (): void {
        $fixture = agentTaskFixture();
        app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$fixture['agent']->user->email],
        ]), $fixture['user']);
        finishRun($fixture, AgentRunStatus::Succeeded, 'Postgres.');

        $agents = app(ListActivity::class)->handle($fixture['user'], fromAgent: true);
        $people = app(ListActivity::class)->handle($fixture['user'], fromAgent: false);

        expect($agents->sole()->kind)->toBe(ActivityKind::AgentFinished)
            ->and($agents->sole()->from_agent)->toBeTrue()
            ->and($people)->toBeEmpty();
    });

    it('clears a line into the archive, read, and puts it back', function (): void {
        $fixture = activityFixture();
        commentForActivity($fixture, $fixture['user'], 'Tia, look', mentionedEmails: [$fixture['teammate']->email]);
        $id = app(ListActivity::class)->handle($fixture['teammate'])->sole()->id;

        expect(fn () => app(ArchiveActivity::class)->handle($fixture['user'], $id))->toThrow(ModelNotFoundException::class);

        app(ArchiveActivity::class)->handle($fixture['teammate'], $id);

        $cleared = app(ListActivity::class)->handle($fixture['teammate'], archived: true)->sole();
        expect(app(ListActivity::class)->handle($fixture['teammate']))->toBeEmpty()
            ->and($cleared->is_archived)->toBeTrue()
            ->and($cleared->is_read)->toBeTrue();

        app(RestoreActivity::class)->handle($fixture['teammate'], $id);

        expect(app(ListActivity::class)->handle($fixture['teammate'])->sole()->is_archived)->toBeFalse()
            ->and(app(ListActivity::class)->handle($fixture['teammate'], archived: true))->toBeEmpty();
    });

    it('clears all of one list and leaves the other', function (): void {
        $fixture = activityFixture();
        commentForActivity($fixture, $fixture['user'], 'Tia, look', mentionedEmails: [$fixture['teammate']->email]);
        $fixture['teammate']->notify(new ActivityNotification(ActivityKind::AgentFinished, 'Frank finished', 'Done', '/tasks/x', 'Frank', fromAgent: true));

        app(ArchiveAllActivity::class)->handle($fixture['teammate'], ArchiveAllActivityData::from(['from_agent' => false]));

        expect(app(ListActivity::class)->handle($fixture['teammate'], fromAgent: false))->toBeEmpty()
            ->and(app(ListActivity::class)->handle($fixture['teammate'], fromAgent: true))->toHaveCount(1)
            ->and(app(ListActivity::class)->handle($fixture['teammate'], archived: true)->sole()->kind)->toBe(ActivityKind::Mentioned);

        app(ArchiveAllActivity::class)->handle($fixture['teammate'], ArchiveAllActivityData::from([]));

        expect(app(ListActivity::class)->handle($fixture['teammate']))->toBeEmpty()
            ->and($fixture['teammate']->unreadNotifications()->count())->toBe(0);
    });

    it('sends the old pages to For you, and clears and restores over http', function (): void {
        $fixture = activityFixture();
        commentForActivity($fixture, $fixture['user'], 'Tia, look', mentionedEmails: [$fixture['teammate']->email]);
        $id = app(ListActivity::class)->handle($fixture['teammate'])->sole()->id;

        $this->actingAs($fixture['teammate'])->get(route('activity.index'))
            ->assertRedirect(route('for-you.index'));
        $this->get(route('for-you.index'))
            ->assertInertia(fn (Assert $page) => $page->component('for-you/index')
                ->where('view', 'everything')
                ->has('for_you.updates', 1)
                ->has('for_you.todos', 0));

        $this->post(route('activity.archive', $id))->assertRedirect();
        $this->get(route('activity.archived'))->assertRedirect(route('for-you.index', ['view' => 'cleared']));
        $this->get(route('for-you.index', ['view' => 'cleared']))
            ->assertInertia(fn (Assert $page) => $page->has('for_you.updates', 1));

        $this->delete(route('activity.restore', $id))->assertRedirect();
        $this->post(route('activity.archive-all'), ['from_agent' => false])->assertRedirect();

        expect(app(ListActivity::class)->handle($fixture['teammate'], archived: true))->toHaveCount(1);
    });
});
