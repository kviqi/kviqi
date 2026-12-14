<?php

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Activity\MarkActivityRead;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Actions\NotificationSettings\Data\UpdateNotificationSettingsData;
use App\Actions\NotificationSettings\GetNotificationSettings;
use App\Actions\NotificationSettings\Helpers\SendPendingEmailNotifications;
use App\Actions\NotificationSettings\SendDueNotificationDigests;
use App\Actions\NotificationSettings\UnsubscribeEmailNotifications;
use App\Actions\NotificationSettings\UpdateNotificationSettings;
use App\Enums\ActivityKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationMessageKind;
use App\Enums\EmailNotificationKind;
use App\Enums\EmailNotificationMode;
use App\Jobs\SendEmailNotificationBatch;
use App\Mail\ActivityDigestEmail;
use App\Models\AiApproval;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\EmailNotificationItem;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotificationSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    config(['mail.default' => 'smtp']);
});

describe('notification preferences', function (): void {
    it('defaults all email notification kinds to off', function (): void {
        Queue::fake();
        $fixture = taskFixture();
        $recipient = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $settings = app(GetNotificationSettings::class)->handle($recipient);

        expect($settings->email_assigned)->toBeFalse()
            ->and($settings->email_mentioned)->toBeFalse()
            ->and($settings->email_replied)->toBeFalse()
            ->and($settings->email_agent_waiting)->toBeFalse()
            ->and($settings->email_mode)->toBe(EmailNotificationMode::Batched)
            ->and($settings->digest_hour)->toBe(8)
            ->and($settings->digest_timezone)->toBe('UTC');

        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::Assigned, $task, 'Assigned to you');

        expect(EmailNotificationItem::query()->where('user_id', $recipient->id)->exists())->toBeFalse();
        Queue::assertNotPushed(SendEmailNotificationBatch::class);
    });

    it('supports partial updates and validates digest hour and timezone', function (): void {
        $fixture = stackFixture();

        $first = app(UpdateNotificationSettings::class)->handle(
            $fixture['member'],
            UpdateNotificationSettingsData::validateAndCreate([
                'email_assigned' => true,
                'email_mentioned' => true,
            ]),
        );

        $second = app(UpdateNotificationSettings::class)->handle(
            $fixture['member'],
            UpdateNotificationSettingsData::validateAndCreate([
                'email_mode' => 'daily_digest',
                'digest_hour' => 9,
                'digest_timezone' => 'Europe/Copenhagen',
            ]),
        );

        expect($first->email_assigned)->toBeTrue()
            ->and($second->email_assigned)->toBeTrue()
            ->and($second->email_mentioned)->toBeTrue()
            ->and($second->email_replied)->toBeFalse()
            ->and($second->email_mode)->toBe(EmailNotificationMode::DailyDigest)
            ->and($second->digest_hour)->toBe(9)
            ->and($second->digest_timezone)->toBe('Europe/Copenhagen');

        expectValidationError(fn () => UpdateNotificationSettingsData::validateAndCreate(['digest_hour' => 25]), 'digest_hour');
        expectValidationError(fn () => UpdateNotificationSettingsData::validateAndCreate(['digest_timezone' => 'Mars/Olympus']), 'digest_timezone');
    });
});

describe('batched email delivery and anti-spam', function (): void {
    it('batches multiple activity notifications into one delayed job and one email with direct links', function (): void {
        Queue::fake();
        Mail::fake();
        $fixture = taskFixture();
        $recipient = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($recipient);
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $recipient->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Ship v1.0']);

        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::Assigned, $task, 'Morten assigned you to Ship v1.0');
        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::Mentioned, $task, 'Morten mentioned you on Ship v1.0', 'Please review');
        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::AgentQuestion, $task, 'Karl asked a question on Ship v1.0', 'Which database?');

        Queue::assertPushedOn('ai', SendEmailNotificationBatch::class);
        Queue::assertPushed(SendEmailNotificationBatch::class, 1);

        $sentCount = app(SendPendingEmailNotifications::class)->handle($recipient);

        expect($sentCount)->toBe(3);

        Mail::assertSent(ActivityDigestEmail::class, function (ActivityDigestEmail $mail) use ($recipient, $task): bool {
            $mail->assertSeeInHtml('Morten assigned you to Ship v1.0');
            $mail->assertSeeInHtml('Morten mentioned you on Ship v1.0');
            $mail->assertSeeInHtml('Karl asked a question on Ship v1.0');
            $mail->assertSeeInHtml(route('tasks.show', $task->public_id));
            $mail->assertSeeInHtml('/notifications/unsubscribe/'.$recipient->id);

            return $mail->hasTo($recipient->email)
                && $mail->hasSubject('3 new notifications on '.config('app.name'));
        });

        // Running again sends nothing (idempotent).
        expect(app(SendPendingEmailNotifications::class)->handle($recipient))->toBe(0);
        Mail::assertSentCount(1);
    });

    it('skips notifications the person already read in the app before the batch sends', function (): void {
        Queue::fake();
        Mail::fake();
        $fixture = taskFixture();
        $recipient = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $recipient->id]);
        $fixture['container']->users()->attach($recipient->id);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::Assigned, $task, 'Assigned to you');
        $notification = $recipient->notifications()->sole();

        app(MarkActivityRead::class)->handle($recipient, $notification->id);

        expect(app(SendPendingEmailNotifications::class)->handle($recipient))->toBe(0);
        Mail::assertNothingSent();
        expect(EmailNotificationItem::query()->where('user_id', $recipient->id)->sole()->skipped_at)->not->toBeNull();
    });

    it('queues chat mentions and agent approvals, and skips them when already seen or decided', function (): void {
        Queue::fake();
        Mail::fake();
        $fixture = agentConversationFixture();
        $owner = $fixture['user'];
        $other = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Anna']);
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $owner->id]);

        $channel = Conversation::factory()->channel($owner)->create(['title' => 'general']);
        $channel->participants()->firstOrCreate(['user_id' => $owner->id]);
        $channel->participants()->firstOrCreate(['user_id' => $other->id]);

        $mentionMsg = app(PostConversationMessage::class)->handle($channel, $other, 'Hey @'.$owner->name.' check this out');
        $approval = AiApproval::factory()->create([
            'requested_by' => $owner->id,
            'agent_id' => $fixture['agent']->id,
            'status' => AgentApprovalStatus::Pending,
        ]);
        app(PostConversationMessage::class)->handle(
            $fixture['conversation'],
            $fixture['agentUser'],
            'Create 2 tasks?',
            ConversationMessageKind::Approval,
            $fixture['task'],
            null,
            $approval,
        );

        expect(EmailNotificationItem::query()->where('user_id', $owner->id)->pluck('kind')->all())
            ->toBe([EmailNotificationKind::Mentioned, EmailNotificationKind::AgentWaiting]);

        // Reading the channel skips the mention, while the still-pending approval is emailed.
        ConversationParticipant::query()
            ->where('conversation_id', $channel->id)
            ->where('user_id', $owner->id)
            ->update(['last_read_message_id' => $mentionMsg->id]);

        expect(app(SendPendingEmailNotifications::class)->handle($owner))->toBe(1);

        Mail::assertSent(ActivityDigestEmail::class, fn (ActivityDigestEmail $mail): bool => count($mail->items) === 1
            && str_contains($mail->items[0]['title'], 'waiting for your approval'));
    });
});

describe('daily digest mode', function (): void {
    it('holds items until the person\'s digest hour and sends at most once per day', function (): void {
        Queue::fake();
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-11 07:30:00', 'UTC'));

        $fixture = taskFixture();
        $recipient = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($recipient);
        UserNotificationSetting::factory()->allEnabled()->dailyDigest(hour: 8, timezone: 'UTC')->create([
            'user_id' => $recipient->id,
        ]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Review launch']);

        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::Replied, $task, 'Morten replied on Review launch');

        Queue::assertNotPushed(SendEmailNotificationBatch::class);
        expect(app(SendDueNotificationDigests::class)->handle())->toBe(0);
        Mail::assertNothingSent();

        // Advance past 08:00 UTC: digest sends once.
        $this->travelTo(CarbonImmutable::parse('2026-12-11 08:05:00', 'UTC'));
        expect(app(SendDueNotificationDigests::class)->handle())->toBe(1);

        Mail::assertSent(ActivityDigestEmail::class, fn (ActivityDigestEmail $mail): bool => $mail->isDigest
            && $mail->hasTo($recipient->email)
            && $mail->hasSubject('Daily digest: 1 notification on '.config('app.name')));

        // Another notification later the same day waits until tomorrow.
        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::Assigned, $task, 'Assigned again');
        expect(app(SendDueNotificationDigests::class)->handle())->toBe(0);
        Mail::assertSentCount(1);
    });
});

describe('unsubscribing from notification emails', function (): void {
    it('confirms on GET without changing settings, then unsubscribes on POST with a signed link', function (): void {
        $fixture = stackFixture();
        $member = $fixture['member'];
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $member->id]);
        EmailNotificationItem::factory()->create(['user_id' => $member->id]);

        $signedUrl = URL::temporarySignedRoute('notifications.email-unsubscribe', now()->addDays(7), ['user' => $member->id]);

        $this->get($signedUrl)
            ->assertOk()
            ->assertSee('Turn off email notifications?');

        expect(UserNotificationSetting::query()->where('user_id', $member->id)->sole()->email_mentioned)->toBeTrue();

        $this->post($signedUrl)
            ->assertOk()
            ->assertSee('Email notifications are off');

        $after = UserNotificationSetting::query()->where('user_id', $member->id)->sole();
        expect($after->hasAnyEnabled())->toBeFalse()
            ->and(EmailNotificationItem::query()->where('user_id', $member->id)->pending()->exists())->toBeFalse();
    });

    it('rejects unsigned unsubscribe requests', function (): void {
        $fixture = stackFixture();

        $this->post(route('notifications.email-unsubscribe.store', ['user' => $fixture['member']->id]))
            ->assertForbidden();
    });

    it('can also unsubscribe directly through the action', function (): void {
        $fixture = stackFixture();
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $fixture['member']->id]);

        app(UnsubscribeEmailNotifications::class)->handle($fixture['member']);

        expect(UserNotificationSetting::query()->where('user_id', $fixture['member']->id)->sole()->hasAnyEnabled())->toBeFalse();
    });
});

describe('review regression coverage', function (): void {
    it('skips queued chat emails when a member is removed from the conversation or the message is deleted', function (): void {
        Queue::fake();
        Mail::fake();
        $fixture = stackFixture();
        $member = $fixture['member'];
        $admin = $fixture['admin'];
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $member->id]);

        $channel = Conversation::factory()->channel($admin)->create(['title' => 'secret']);
        $channel->participants()->firstOrCreate(['user_id' => $admin->id]);
        $channel->participants()->firstOrCreate(['user_id' => $member->id]);

        app(PostConversationMessage::class)->handle($channel, $admin, 'Hey @'.$member->name.' confidential details');

        // Revoke chat membership before the delayed batch runs.
        ConversationParticipant::query()
            ->where('conversation_id', $channel->id)
            ->where('user_id', $member->id)
            ->delete();

        expect(app(SendPendingEmailNotifications::class)->handle($member))->toBe(0);
        Mail::assertNothingSent();
        expect(EmailNotificationItem::query()->where('user_id', $member->id)->sole()->skipped_at)->not->toBeNull();
    });

    it('drops queued chat notifications when the message or conversation is deleted before sending', function (): void {
        Queue::fake();
        Mail::fake();
        $fixture = stackFixture();
        $member = $fixture['member'];
        $admin = $fixture['admin'];
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $member->id]);

        $channel = Conversation::factory()->channel($admin)->create(['title' => 'ephemeral']);
        $channel->participants()->firstOrCreate(['user_id' => $admin->id]);
        $channel->participants()->firstOrCreate(['user_id' => $member->id]);

        $firstMessage = app(PostConversationMessage::class)->handle($channel, $admin, 'Hey @'.$member->name.' delete me');
        $firstMessage->delete();

        expect(EmailNotificationItem::query()->where('user_id', $member->id)->exists())->toBeFalse();

        app(PostConversationMessage::class)->handle($channel, $admin, 'Hey @'.$member->name.' channel going away');
        $channel->delete();

        expect(EmailNotificationItem::query()->where('user_id', $member->id)->exists())->toBeFalse();
        expect(app(SendPendingEmailNotifications::class)->handle($member))->toBe(0);
        Mail::assertNothingSent();
    });

    it('skips queued task emails when the person loses access to an invited project', function (): void {
        Queue::fake();
        Mail::fake();
        $fixture = taskFixture();
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($member);
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $member->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        app(NotifyActivity::class)->handle([$member], $fixture['user'], ActivityKind::Assigned, $task, 'Assigned to secret task');

        // Remove member from the private project before the email sends.
        $fixture['container']->users()->detach($member);

        expect(app(SendPendingEmailNotifications::class)->handle($member))->toBe(0);
        Mail::assertNothingSent();
        expect(EmailNotificationItem::query()->where('user_id', $member->id)->sole()->skipped_at)->not->toBeNull();
    });

    it('accepts activity titles longer than 255 characters without failing the insert', function (): void {
        Queue::fake();
        $fixture = taskFixture();
        $recipient = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($recipient);
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $recipient->id]);
        $longTitle = str_repeat('A', 255);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => $longTitle]);

        app(NotifyActivity::class)->handle(
            [$recipient],
            $fixture['user'],
            ActivityKind::Mentioned,
            $task,
            $fixture['user']->name.' mentioned you on '.$longTitle,
        );

        $item = EmailNotificationItem::query()->where('user_id', $recipient->id)->sole();
        expect(mb_strlen($item->title))->toBeLessThanOrEqual(258)
            ->and($item->title)->toContain('mentioned you on');
    });

    it('schedules pending daily digest items when switching to batched mode', function (): void {
        Queue::fake();
        $fixture = taskFixture();
        $recipient = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($recipient);
        UserNotificationSetting::factory()->allEnabled()->dailyDigest()->create(['user_id' => $recipient->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        app(NotifyActivity::class)->handle([$recipient], $fixture['user'], ActivityKind::Assigned, $task, 'Assigned');
        $item = EmailNotificationItem::query()->where('user_id', $recipient->id)->sole();
        expect($item->send_after)->toBeNull();
        Queue::assertNotPushed(SendEmailNotificationBatch::class);

        app(UpdateNotificationSettings::class)->handle(
            $recipient,
            UpdateNotificationSettingsData::validateAndCreate(['email_mode' => 'batched']),
        );

        expect($item->fresh()->send_after)->not->toBeNull();
        Queue::assertPushedOn('ai', SendEmailNotificationBatch::class);
    });

    it('does not overlap sends when another worker already holds the user delivery lock', function (): void {
        Queue::fake();
        Mail::fake();
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($member);
        UserNotificationSetting::factory()->allEnabled()->create(['user_id' => $member->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        app(NotifyActivity::class)->handle([$member], $fixture['user'], ActivityKind::Assigned, $task, 'Assigned to you');

        $lock = Cache::lock("email-notifications:user:{$member->id}", 60);
        expect($lock->get())->toBeTrue();

        try {
            expect(app(SendPendingEmailNotifications::class)->handle($member))->toBe(0);
            Mail::assertNothingSent();
        } finally {
            $lock->release();
        }

        expect(app(SendPendingEmailNotifications::class)->handle($member))->toBe(1);
        Mail::assertSentCount(1);
    });
});
