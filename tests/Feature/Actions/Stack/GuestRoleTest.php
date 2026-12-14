<?php

use App\Actions\AgentRun\GetTaskAgentPanel;
use App\Actions\Container\Data\SyncContainerUsersData;
use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Container\SyncContainerUsers;
use App\Actions\Conversation\AddConversationMembers;
use App\Actions\Conversation\CountUnreadMessages;
use App\Actions\Conversation\Data\AddConversationMembersData;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Actions\Conversation\JoinChannel;
use App\Actions\Conversation\ListMessageablePeople;
use App\Actions\Conversation\ListPublicChannels;
use App\Actions\NotificationSettings\Helpers\SendPendingEmailNotifications;
use App\Actions\Routine\Helpers\RoutineAccess;
use App\Actions\Search\Data\SearchHitData;
use App\Actions\Search\Data\SearchQueryData;
use App\Actions\Search\Search;
use App\Actions\Stack\ChangeStackUserRole;
use App\Actions\Stack\Data\ChangeStackUserRoleData;
use App\Actions\Stack\Data\InviteStackUserData;
use App\Actions\Stack\Helpers\StopAgentWorkForGuest;
use App\Actions\Stack\ListStackUsers;
use App\Actions\Standup\Helpers\CollectStandupActivity;
use App\Actions\Task\BulkDeleteTasks;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\BulkDeleteTasksData;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Actions\Task\Helpers\AssignTaskUsers;
use App\Actions\Task\MoveTaskToContainer;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\TaskComment\Helpers\FindTaskGroupMentions;
use App\Actions\TaskComment\Helpers\ParseTaskCommentMentions;
use App\Enums\AgentFollowUpStatus;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationKind;
use App\Enums\ConversationNotifications;
use App\Enums\ConversationVisibility;
use App\Enums\EmailNotificationMode;
use App\Enums\RoutineStatus;
use App\Enums\StackRole;
use App\Events\UserNotified;
use App\Events\UserWorkspaceChanged;
use App\Jobs\CleanUpAfterBecomingGuestJob;
use App\Mail\ActivityDigestEmail;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\GetTask;
use App\Mcp\Tools\Personal\CreateContainer;
use App\Mcp\Tools\Personal\ListAgents;
use App\Mcp\Tools\Personal\RevokeConnection;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiConnection;
use App\Models\AiFollowUp;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\EmailNotificationItem;
use App\Models\ProjectNote;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use App\Models\User;
use App\Models\UserNotificationSetting;
use App\Notifications\ActivityNotification;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

/**
 * A stack with a guest who is a member of one stack-visible project, and another
 * stack-visible project they are not in.
 *
 * @return array<string, mixed>
 */
function guestFixture(): array
{
    $fixture = stackFixture();
    $fixture['container']->update(['visibility' => ContainerVisibility::Stack]);
    $fixture['other'] = Container::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'status_set_id' => $fixture['set']->id,
        'visibility' => ContainerVisibility::Stack,
    ]);
    $fixture['guest'] = User::factory()->guest()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['container']->users()->attach([$fixture['guest']->id, $fixture['member']->id]);

    return $fixture;
}

describe('guest visibility', function (): void {
    it('sees only containers they are a member of', function (): void {
        $fixture = guestFixture();
        $viewer = app(ContainerViewer::class);

        expect($viewer->allows($fixture['guest'], $fixture['container']))->toBeTrue()
            ->and($viewer->allows($fixture['guest'], $fixture['other']))->toBeFalse()
            ->and($viewer->allows($fixture['member'], $fixture['other']))->toBeTrue();

        $ids = app(ApplyVisibleContainersScope::class)
            ->handle(Container::query()->withoutGlobalScope('stack'), $fixture['guest'])
            ->pluck('id')
            ->all();

        expect($ids)->toBe([$fixture['container']->id]);
    });

    it('does not see tasks outside their containers', function (): void {
        $fixture = guestFixture();
        $inside = Task::factory()->create(['container_id' => $fixture['container']->id]);
        $outside = Task::factory()->create(['container_id' => $fixture['other']->id]);

        expect(Gate::forUser($fixture['guest'])->allows('view', $inside))->toBeTrue()
            ->and(Gate::forUser($fixture['guest'])->allows('view', $outside))->toBeFalse();
    });

    it('lists only people who share a project with them', function (): void {
        $fixture = guestFixture();

        $stackEmails = app(ListStackUsers::class)->handle($fixture['guest'], true)->pluck('email')->all();
        $pickerEmails = app(ListMessageablePeople::class)->handle($fixture['guest'])->pluck('email')->all();

        expect($stackEmails)->toEqualCanonicalizing([$fixture['guest']->email, $fixture['member']->email])
            ->and($pickerEmails)->toBe([$fixture['member']->email])
            ->and(app(ListStackUsers::class)->handle($fixture['member'], true)->pluck('email')->all())
            ->toContain($fixture['admin']->email, $fixture['guest']->email);
    });

    it('lists no agents, even ones in their projects', function (): void {
        $fixture = guestFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();
        $fixture['container']->users()->attach($agent->user_id);

        expect(app(ListStackUsers::class)->handle($fixture['guest'])->pluck('email')->all())
            ->toEqualCanonicalizing([$fixture['guest']->email, $fixture['member']->email])
            ->and(app(ListStackUsers::class)->handle($fixture['member'])->pluck('email')->all())
            ->toContain($agent->user->email);
    });

    it('finds nothing outside their projects when searching', function (): void {
        $fixture = guestFixture();
        $token = 'guest'.uniqid();
        $fixture['container']->update(['name' => "{$token} theirs"]);
        $fixture['other']->update(['name' => "{$token} elsewhere"]);
        $inside = Task::factory()->create(['container_id' => $fixture['container']->id, 'title' => "{$token} inside"]);
        $outside = Task::factory()->create(['container_id' => $fixture['other']->id, 'title' => "{$token} outside"]);
        $insideComment = TaskComment::factory()->create(['task_id' => $inside->id, 'user_id' => $fixture['member']->id, 'body' => "{$token} inside"]);
        TaskComment::factory()->create(['task_id' => $outside->id, 'user_id' => $fixture['member']->id, 'body' => "{$token} outside"]);
        $insideNote = ProjectNote::factory()->for($fixture['container'])->create(['body' => "{$token} inside"]);
        ProjectNote::factory()->for($fixture['other'])->create(['body' => "{$token} outside"]);

        $result = app(Search::class)->handle($fixture['guest'], SearchQueryData::from(['q' => $token]));
        $ids = fn (iterable $hits): array => collect($hits)
            ->map(fn (mixed $hit): string => $hit instanceof SearchHitData ? $hit->public_id : (string) $hit['public_id'])
            ->all();

        expect($ids($result->tasks))->toBe([$inside->public_id])
            ->and($ids($result->containers))->toBe([$fixture['container']->public_id])
            ->and($ids($result->comments))->toBe([$insideComment->public_id])
            ->and($ids($result->notes))->toBe([$insideNote->public_id]);
    });

    it('is left out of @everyone on a stack-wide project they are not in', function (): void {
        $fixture = guestFixture();
        $outside = Task::factory()->create(['container_id' => $fixture['other']->id]);
        $inside = Task::factory()->create(['container_id' => $fixture['container']->id]);
        $mentions = app(FindTaskGroupMentions::class);

        expect($mentions->handle($outside, '@everyone look')['users']->pluck('id')->all())
            ->toContain($fixture['member']->id)
            ->not->toContain($fixture['guest']->id)
            ->and($mentions->handle($inside, '@everyone look')['users']->pluck('id')->all())
            ->toContain($fixture['guest']->id);
    });

    it('can only be mentioned on tasks they can see', function (): void {
        $fixture = guestFixture();
        $outside = Task::factory()->create(['container_id' => $fixture['other']->id]);
        $inside = Task::factory()->create(['container_id' => $fixture['container']->id]);
        $parse = app(ParseTaskCommentMentions::class);

        expect($parse->handle($inside, 'Look', [$fixture['guest']->email])->pluck('id')->all())
            ->toBe([$fixture['guest']->id])
            ->and($parse->handle($outside, 'Look', [$fixture['member']->email])->pluck('id')->all())
            ->toBe([$fixture['member']->id])
            ->and(fn () => $parse->handle($outside, 'Look', [$fixture['guest']->email]))
            ->toThrow(ValidationException::class);
    });

    it('only browses and joins channels of their projects', function (): void {
        $fixture = guestFixture();
        $channel = fn (Container $container): Conversation => Conversation::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => ConversationKind::Channel,
            'visibility' => ConversationVisibility::Public,
            'container_id' => $container->id,
        ]);
        $theirs = $channel($fixture['container']);
        $elsewhere = $channel($fixture['other']);

        expect(app(ListPublicChannels::class)->handle($fixture['guest'])->pluck('public_id')->all())
            ->toBe([$theirs->public_id]);

        app(JoinChannel::class)->handle($fixture['guest'], $theirs->public_id);

        expect(fn () => app(JoinChannel::class)->handle($fixture['guest'], $elsewhere->public_id))
            ->toThrow(ModelNotFoundException::class);
    });
});

describe('guest permissions', function (): void {
    it('cannot manage containers', function (): void {
        $fixture = guestFixture();
        $gate = Gate::forUser($fixture['guest']);

        expect($gate->allows('create', Container::class))->toBeFalse()
            ->and($gate->allows('update', $fixture['container']))->toBeFalse()
            ->and($gate->allows('delete', $fixture['container']))->toBeFalse()
            ->and($gate->allows('syncUsers', $fixture['container']))->toBeFalse()
            ->and(Gate::forUser($fixture['member'])->allows('create', Container::class))->toBeTrue();
    });

    it('cannot delete tasks, even in their own projects', function (): void {
        $fixture = guestFixture();
        $task = Task::factory()->create(['container_id' => $fixture['container']->id]);

        expect(Gate::forUser($fixture['guest'])->allows('update', $task))->toBeTrue()
            ->and(Gate::forUser($fixture['guest'])->allows('delete', $task))->toBeFalse()
            ->and(Gate::forUser($fixture['member'])->allows('delete', $task))->toBeTrue();
    });

    it('cannot use or create agents and routines', function (): void {
        $fixture = guestFixture();
        $gate = Gate::forUser($fixture['guest']);

        expect(AiAgent::query()->usableBy($fixture['guest'])->exists())->toBeFalse()
            ->and(AiAgent::query()->viewableBy($fixture['guest'])->exists())->toBeFalse()
            ->and($gate->allows('create', AiAgent::class))->toBeFalse()
            ->and($gate->allows('viewAny', AiAgent::class))->toBeFalse()
            ->and($gate->allows('create', AiRoutine::class))->toBeFalse()
            ->and($gate->allows('viewAny', AiRoutine::class))->toBeFalse();
    });

    it('starts no agent run by mentioning an agent in a comment', function (): void {
        $fixture = agentTaskFixture();
        $fixture['user']->update(['stack_role' => StackRole::Guest]);
        $fixture['container']->users()->syncWithoutDetaching([$fixture['user']->id]);

        app(CreateTaskComment::class)->handle($fixture['user']->fresh(), $fixture['task'], CreateTaskCommentData::from([
            'body' => 'Which database should we use?',
            'mentioned_user_emails' => [$fixture['agent']->user->email],
        ]));

        expect(AiRun::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });

    it('is turned away from agents, routines and invites in the web app', function (string $method, string $uri): void {
        $fixture = guestFixture();

        $this->actingAs($fixture['guest'])->{$method}($uri)->assertForbidden();
    })->with([
        'agents' => ['get', '/agents'],
        'routines' => ['get', '/routines'],
        'invites' => ['post', '/stack/invites'],
        'status sets' => ['get', '/status-sets'],
        'members' => ['get', '/stack-settings/members'],
    ]);

    it('is turned away from creating a project in the web app', function (): void {
        $fixture = guestFixture();

        // The route is open to guests; the container policy turns them away.
        $this->actingAs($fixture['guest'])->post('/containers', [
            'type' => 'project',
            'name' => 'Client project',
            'status_set_key' => $fixture['set']->key,
        ])->assertForbidden();

        expect(Container::query()->withoutGlobalScope('stack')->where('name', 'Client project')->exists())->toBeFalse();
    });
});

describe('guest role changes', function (): void {
    it('accepts the guest role when inviting and changing roles', function (): void {
        $fixture = guestFixture();

        expect(InviteStackUserData::validateAndCreate(['email' => 'client@example.com', 'stack_role' => 'guest'])->stack_role)
            ->toBe(StackRole::Guest);

        app(ChangeStackUserRole::class)->handle($fixture['admin'], ChangeStackUserRoleData::from([
            'email' => $fixture['member']->email,
            'stack_role' => 'guest',
        ]));

        expect($fixture['member']->fresh()->stack_role)->toBe(StackRole::Guest);
    });

    it('leaves chats outside their projects, pauses their routines and cancels their follow-ups and runs', function (): void {
        $fixture = guestFixture();
        $member = $fixture['member'];
        $channel = fn (Container $container): Conversation => Conversation::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => ConversationKind::Channel,
            'visibility' => ConversationVisibility::Public,
            'container_id' => $container->id,
        ]);
        $theirs = $channel($fixture['container']);
        $elsewhere = $channel($fixture['other']);
        ConversationParticipant::factory()->create(['conversation_id' => $theirs->id, 'user_id' => $member->id]);
        ConversationParticipant::factory()->create(['conversation_id' => $elsewhere->id, 'user_id' => $member->id]);
        $direct = Conversation::factory()->create(['stack_id' => $fixture['stack']->id, 'kind' => ConversationKind::Direct]);
        ConversationParticipant::factory()->create(['conversation_id' => $direct->id, 'user_id' => $member->id]);
        ConversationParticipant::factory()->create(['conversation_id' => $direct->id, 'user_id' => $fixture['admin']->id]);

        $agent = AiAgent::factory()->ownedBy($member)->create();
        $routine = AiRoutine::factory()->forAgent($agent)->create();
        $followUp = AiFollowUp::factory()->forAgent($agent)->create();
        $run = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $agent->id, 'requested_by' => $member->id]);
        $othersRun = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $agent->id, 'requested_by' => $fixture['admin']->id]);

        app(ChangeStackUserRole::class)->handle($fixture['admin'], ChangeStackUserRoleData::from([
            'email' => $member->email,
            'stack_role' => 'guest',
        ]));

        $chatIds = Conversation::query()->withoutGlobalScope('stack')->withParticipant($member)->pluck('id')->all();

        // Direct conversations stay on purpose: they belong to the other person too.
        expect($chatIds)->toEqualCanonicalizing([$theirs->id, $direct->id])
            ->and($run->fresh()->status)->toBe(AgentRunStatus::Cancelled)
            ->and($othersRun->fresh()->status)->toBe(AgentRunStatus::Queued)
            ->and($routine->fresh()->status)->toBe(RoutineStatus::Paused)
            ->and($routine->fresh()->paused_reason)->toBe(StopAgentWorkForGuest::REASON)
            ->and($routine->fresh()->next_run_at)->toBeNull()
            ->and($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Cancelled)
            ->and(app(RoutineAccess::class)->resolve($routine->fresh()))->toBe('its owner can no longer use routines');
    });

    it('loses chats outside their projects at once, before the queued tidy-up runs', function (): void {
        Queue::fake();
        $fixture = guestFixture();
        $member = $fixture['member'];
        $channel = fn (Container $container): Conversation => Conversation::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => ConversationKind::Channel,
            'visibility' => ConversationVisibility::Public,
            'container_id' => $container->id,
        ]);
        $theirs = $channel($fixture['container']);
        $elsewhere = $channel($fixture['other']);
        $direct = Conversation::factory()->create(['stack_id' => $fixture['stack']->id, 'kind' => ConversationKind::Direct]);

        foreach ([$theirs, $elsewhere, $direct] as $conversation) {
            ConversationParticipant::factory()->create(['conversation_id' => $conversation->id, 'user_id' => $member->id]);
        }

        app(ChangeStackUserRole::class)->handle($fixture['admin'], ChangeStackUserRoleData::from([
            'email' => $member->email,
            'stack_role' => 'guest',
        ]));
        $guest = $member->fresh();

        expect(ConversationParticipant::query()->where('conversation_id', $elsewhere->id)->where('user_id', $guest->id)->exists())->toBeTrue()
            ->and(Conversation::query()->withoutGlobalScope('stack')->withParticipant($guest)->pluck('id')->all())->toEqualCanonicalizing([$theirs->id, $direct->id])
            ->and(Gate::forUser($guest)->allows('view', $elsewhere))->toBeFalse()
            ->and(Gate::forUser($guest)->allows('view', $theirs))->toBeTrue()
            ->and(Gate::forUser($guest)->allows('view', $direct))->toBeTrue();
    });

    it('receives no notifications, broadcasts, emails or unread counts from unrelated chats before tidy-up runs', function (): void {
        config(['mail.default' => 'smtp']);
        Queue::fake();
        Mail::fake();
        Event::fake([UserNotified::class, UserWorkspaceChanged::class]);

        $fixture = guestFixture();
        $member = $fixture['member'];
        UserNotificationSetting::query()->create([
            'user_id' => $member->id,
            'email_mode' => EmailNotificationMode::Batched,
            'email_mentioned' => true,
        ]);

        $channel = fn (?Container $container): Conversation => Conversation::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => ConversationKind::Channel,
            'visibility' => ConversationVisibility::Public,
            'container_id' => $container?->id,
        ]);
        $theirs = $channel($fixture['container']);
        $elsewhere = $channel($fixture['other']);
        $unattached = $channel(null);

        foreach ([$theirs, $elsewhere, $unattached] as $conversation) {
            ConversationParticipant::factory()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $member->id,
                'notifications' => ConversationNotifications::All,
            ]);
            ConversationParticipant::factory()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $fixture['admin']->id,
                'notifications' => ConversationNotifications::All,
            ]);
        }

        // Queue a mention email before the role change, to ensure pending emails are also skipped.
        app(PostConversationMessage::class)->handle($elsewhere, $fixture['admin'], '@everyone before becoming guest');
        expect(EmailNotificationItem::query()->where('user_id', $member->id)->where('conversation_id', $elsewhere->id)->pending()->count())->toBe(1);

        Event::fake([UserNotified::class, UserWorkspaceChanged::class]);

        app(ChangeStackUserRole::class)->handle($fixture['admin'], ChangeStackUserRoleData::from([
            'email' => $member->email,
            'stack_role' => 'guest',
        ]));
        $guest = $member->fresh();

        app(PostConversationMessage::class)->handle($elsewhere, $fixture['admin'], '@everyone secret project update');
        app(PostConversationMessage::class)->handle($unattached, $fixture['admin'], '@everyone internal stack note');
        app(PostConversationMessage::class)->handle($theirs, $fixture['admin'], '@everyone visible project update');

        Event::assertNotDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->userId === $guest->id
            && in_array($event->key, ['conversation-'.$elsewhere->public_id, 'conversation-'.$unattached->public_id], true));
        Event::assertDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->userId === $guest->id
            && $event->key === 'conversation-'.$theirs->public_id);

        Event::assertNotDispatched(UserWorkspaceChanged::class, fn (UserWorkspaceChanged $event): bool => $event->userId === $guest->id
            && in_array($event->publicId, [$elsewhere->public_id, $unattached->public_id], true));
        Event::assertDispatched(UserWorkspaceChanged::class, fn (UserWorkspaceChanged $event): bool => $event->userId === $guest->id
            && $event->publicId === $theirs->public_id);

        expect(EmailNotificationItem::query()->where('user_id', $guest->id)->where('conversation_id', $elsewhere->id)->pending()->count())->toBe(1)
            ->and(EmailNotificationItem::query()->where('user_id', $guest->id)->where('conversation_id', $unattached->id)->pending()->count())->toBe(0)
            ->and(app(CountUnreadMessages::class)->handle($guest))->toBe(1)
            ->and(app(SendPendingEmailNotifications::class)->handle($guest))->toBe(1);

        Mail::assertSent(ActivityDigestEmail::class, fn (ActivityDigestEmail $mail): bool => count($mail->items) === 1
            && str_contains($mail->items[0]['body'], 'visible project update'));
    });

    it('tidies up in a queued job after the change is saved', function (): void {
        Queue::fake();
        $fixture = guestFixture();

        app(ChangeStackUserRole::class)->handle($fixture['admin'], ChangeStackUserRoleData::from([
            'email' => $fixture['member']->email,
            'stack_role' => 'guest',
        ]));

        Queue::assertPushed(CleanUpAfterBecomingGuestJob::class, fn (CleanUpAfterBecomingGuestJob $job): bool => $job->userId === $fixture['member']->id);
    });

    it('leaves someone alone who is no longer a guest when the tidy-up runs', function (): void {
        $fixture = guestFixture();
        $channel = Conversation::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => ConversationKind::Channel,
            'visibility' => ConversationVisibility::Public,
            'container_id' => $fixture['other']->id,
        ]);
        ConversationParticipant::factory()->create(['conversation_id' => $channel->id, 'user_id' => $fixture['member']->id]);

        dispatch_sync(new CleanUpAfterBecomingGuestJob($fixture['member']->id));

        expect(Conversation::query()->withoutGlobalScope('stack')->withParticipant($fixture['member'])->pluck('id')->all())
            ->toBe([$channel->id]);
    });

    it('keeps the last admin from becoming a guest', function (): void {
        $fixture = guestFixture();

        expect(fn () => app(ChangeStackUserRole::class)->handle($fixture['admin'], ChangeStackUserRoleData::from([
            'email' => $fixture['admin']->email,
            'stack_role' => 'guest',
        ])))->toThrow(ValidationException::class, 'Make someone else an admin first.');
    });
});

describe('guest chats, agents and tasks', function (): void {
    it('can only be added to chats and channels of their projects', function (): void {
        $fixture = guestFixture();
        $channel = fn (?Container $container): Conversation => Conversation::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => ConversationKind::Channel,
            'visibility' => ConversationVisibility::Public,
            'container_id' => $container?->id,
        ]);
        $add = fn (Conversation $conversation): Conversation => app(AddConversationMembers::class)->handle(
            $fixture['member'],
            $conversation,
            AddConversationMembersData::from(['emails' => [$fixture['guest']->email]]),
        );
        $theirs = $channel($fixture['container']);

        $add($theirs);

        expect(Conversation::query()->withoutGlobalScope('stack')->withParticipant($fixture['guest'])->pluck('id')->all())
            ->toBe([$theirs->id])
            ->and(fn () => $add($channel($fixture['other'])))
            ->toThrow(ValidationException::class, 'Guests can only be added to chats and channels of their projects.')
            ->and(fn () => $add($channel(null)))
            ->toThrow(ValidationException::class, 'Guests can only be added to chats and channels of their projects.');
    });

    it('leaves a project\'s channels when taken off the project', function (): void {
        $fixture = guestFixture();
        $channel = Conversation::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => ConversationKind::Channel,
            'visibility' => ConversationVisibility::Public,
            'container_id' => $fixture['container']->id,
        ]);
        ConversationParticipant::factory()->create(['conversation_id' => $channel->id, 'user_id' => $fixture['guest']->id]);
        ConversationParticipant::factory()->create(['conversation_id' => $channel->id, 'user_id' => $fixture['member']->id]);

        app(SyncContainerUsers::class)->handle(
            $fixture['container'],
            SyncContainerUsersData::from(['user_emails' => [$fixture['member']->email]]),
            $fixture['admin'],
        );

        expect(ConversationParticipant::query()->where('conversation_id', $channel->id)->pluck('user_id')->all())
            ->toBe([$fixture['member']->id]);
    });

    it('sees no agent runs on tasks in their projects, and decides no approvals', function (): void {
        $fixture = guestFixture();
        $task = Task::factory()->create(['container_id' => $fixture['container']->id]);
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $agent->id,
            'task_id' => $task->id,
            'conversation_id' => null,
            'requested_by' => $fixture['member']->id,
        ]);
        $approval = AiApproval::factory()->forRun($run)->create();
        $viewable = fn (User $user): bool => AiRun::query()
            ->viewableBy($user, app(ApplyVisibleTasksScope::class)->handle(Task::query(), $user))
            ->whereKey($run->id)
            ->exists();

        expect(Gate::forUser($fixture['member'])->allows('view', $run))->toBeTrue()
            ->and($viewable($fixture['member']))->toBeTrue()
            ->and(app(GetTaskAgentPanel::class)->handle($fixture['member'], $task)->runs)->toHaveCount(1)
            ->and(Gate::forUser($fixture['member'])->allows('decide', $approval))->toBeTrue()
            ->and(Gate::forUser($fixture['guest'])->allows('view', $run))->toBeFalse()
            ->and($viewable($fixture['guest']))->toBeFalse()
            ->and(app(GetTaskAgentPanel::class)->handle($fixture['guest'], $task, true))
            ->runs->toBe([])
            ->agents->toBe([])
            ->agent_states->toBe([]);

        $fixture['member']->update(['stack_role' => StackRole::Guest]);

        expect(Gate::forUser($fixture['member']->fresh())->allows('decide', $approval))->toBeFalse();
    });

    it('starts no agent by assigning it or moving a task into its lane', function (): void {
        $fixture = agentTaskFixture(fn (array $fixture): User => User::factory()->guest()->create(['stack_id' => $fixture['stack']->id]));
        $guest = $fixture['owner'];
        $fixture['container']->users()->attach($guest->id);
        Status::factory()->for($fixture['set'])->active()->create(['key' => 'in_progress', 'name' => 'In progress', 'sort_order' => 1]);
        saveAgentLanes($fixture, $fixture['agent'], ['listen_status_key' => 'in_progress']);

        expect(fn () => app(AssignTaskUsers::class)->handle($guest, $fixture['task'], [(int) $fixture['agent']->user_id]))
            ->toThrow(ValidationException::class);

        $this->actingAs($guest);
        app(ChangeTaskStatus::class)->handle($fixture['task']->fresh(), ChangeTaskStatusData::from(['status_key' => 'in_progress']), $guest);

        expect($fixture['task']->fresh()->status->key)->toBe('in_progress')
            ->and(AiRun::query()->withoutGlobalScope('stack')->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });

    it('cannot bulk delete tasks or move one out of their projects', function (): void {
        $fixture = guestFixture();
        $task = Task::factory()->create(['container_id' => $fixture['container']->id]);

        expect(fn () => app(BulkDeleteTasks::class)->handle(BulkDeleteTasksData::from([
            'container_public_id' => $fixture['container']->public_id,
            'task_public_ids' => [$task->public_id],
        ]), $fixture['guest']))->toThrow(ValidationException::class)
            ->and(fn () => app(MoveTaskToContainer::class)->handle($task, MoveTaskToContainerData::from([
                'container_public_id' => $fixture['other']->public_id,
            ]), $fixture['guest']))->toThrow(ValidationException::class)
            ->and(Task::query()->whereKey($task->id)->value('container_id'))->toBe($fixture['container']->id);
    });

    it('sees a sprint only when they are a member of the sprint itself', function (): void {
        $fixture = guestFixture();
        $sprint = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'visibility' => ContainerVisibility::Stack,
        ]);
        $viewer = app(ContainerViewer::class);

        expect($viewer->allows($fixture['guest'], $sprint))->toBeFalse();

        $sprint->users()->attach($fixture['guest']->id);

        expect($viewer->allows($fixture['guest'], $sprint->fresh()))->toBeTrue();
    });

    it('no longer sees agents they owned before becoming a guest', function (): void {
        $fixture = guestFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();

        expect($agent->fresh()->isViewableBy($fixture['member']))->toBeTrue();

        app(ChangeStackUserRole::class)->handle($fixture['admin'], ChangeStackUserRoleData::from([
            'email' => $fixture['member']->email,
            'stack_role' => 'guest',
        ]));
        $guest = $fixture['member']->fresh();

        expect(AiAgent::query()->viewableBy($guest)->exists())->toBeFalse()
            ->and($agent->fresh()->isViewableBy($guest))->toBeFalse()
            ->and($agent->fresh()->isViewableBy($fixture['admin']))->toBeTrue();
    });
});

describe('guest personal MCP', function (): void {
    it('gets only guest tools', function (): void {
        $fixture = guestFixture();
        $task = Task::factory()->create(['container_id' => $fixture['container']->id]);

        PersonalServer::actingAs($fixture['guest'])
            ->tool(GetTask::class, ['task' => $task->public_id])
            ->assertOk();

        PersonalServer::actingAs($fixture['guest'])
            ->tool(ListAgents::class)
            ->assertHasErrors();

        PersonalServer::actingAs($fixture['guest'])
            ->tool(CreateContainer::class, ['name' => 'Mine', 'type' => 'project'])
            ->assertHasErrors();
    });

    it('cannot read a task outside their projects', function (): void {
        $fixture = guestFixture();
        $task = Task::factory()->create(['container_id' => $fixture['other']->id]);

        PersonalServer::actingAs($fixture['guest'])
            ->tool(GetTask::class, ['task' => $task->public_id])
            ->assertHasErrors();
    });
});

describe('guests and tasks they can no longer see', function (): void {
    it('tells a watcher or thread author nothing about a task outside their projects', function (): void {
        Notification::fake();
        $fixture = guestFixture();
        $task = Task::factory()->create(['container_id' => $fixture['other']->id]);
        $task->stakeholders()->attach([$fixture['guest']->id, $fixture['admin']->id]);
        $root = TaskComment::factory()->create(['task_id' => $task->id, 'user_id' => $fixture['guest']->id]);

        app(CreateTaskComment::class)->handle($fixture['member'], $task, CreateTaskCommentData::from([
            'body' => '@watchers have a look',
            'parent_public_id' => null,
            'mentioned_user_emails' => null,
        ]));
        app(CreateTaskComment::class)->handle($fixture['member'], $task, CreateTaskCommentData::from([
            'body' => 'A reply',
            'parent_public_id' => $root->public_id,
            'mentioned_user_emails' => null,
        ]));

        Notification::assertSentTo($fixture['admin'], ActivityNotification::class);
        Notification::assertNotSentTo($fixture['guest'], ActivityNotification::class);
    });

    it('leaves tasks outside their projects out of their standup', function (): void {
        $fixture = guestFixture();
        $inside = Task::factory()->create(['container_id' => $fixture['container']->id]);
        $outside = Task::factory()->create(['container_id' => $fixture['other']->id]);

        foreach ([$inside, $outside] as $task) {
            $task->assignees()->attach($fixture['guest']->id);
            TaskActivityLog::factory()->statusChanged()->create(['task_id' => $task->id, 'user_id' => $fixture['member']->id, 'created_at' => now()->subHour()]);
            TaskComment::factory()->create(['task_id' => $task->id, 'user_id' => $fixture['guest']->id, 'created_at' => now()->subHour()]);
        }

        $activity = app(CollectStandupActivity::class)->handle($fixture['guest'], now()->subDay());

        expect(array_values(array_unique(array_column($activity['events'], 'task_public_id'))))->toBe([$inside->public_id])
            ->and(array_column($activity['comments'], 'task_public_id'))->toBe([$inside->public_id]);
    });

    it('cannot revoke a connection from an agent they owned', function (): void {
        $fixture = guestFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['guest'])->create();
        $connection = AiConnection::factory()->create(['stack_id' => $fixture['stack']->id]);
        $connection->grants()->create(['agent_id' => $agent->id]);

        expect(Gate::forUser($fixture['guest'])->allows('revoke-connection', [$connection, $agent]))->toBeFalse();

        PersonalServer::actingAs($fixture['guest'])
            ->tool(RevokeConnection::class, ['connection' => $connection->public_id, 'agent' => $agent->public_id])
            ->assertHasErrors();

        expect($connection->grants()->count())->toBe(1);
    });
});
