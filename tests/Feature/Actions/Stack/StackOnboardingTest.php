<?php

use App\Actions\Stack\AcceptStackInvite;
use App\Actions\Stack\CreateStack;
use App\Actions\Stack\Data\CreateStackData;
use App\Actions\Stack\Data\InviteStackUserData;
use App\Actions\Stack\Data\RegisterUserData;
use App\Actions\Stack\InviteStackUser;
use App\Actions\Stack\ListPendingStackInvites;
use App\Actions\Stack\RegisterUser;
use App\Enums\StackRole;
use App\Models\StackInvite;
use App\Models\User;
use App\Notifications\StackInviteNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

describe('RegisterUser action', function (): void {
    it('creates a user without a workspace or api token', function (): void {
        $email = uniqid().'@register-user.test';

        $user = app(RegisterUser::class)->handle(RegisterUserData::from([
            'name' => 'Jane Doe',
            'email' => $email,
            'password' => 'password123',
        ]));

        expect($user->email)->toBe(strtolower($email));
        expect($user->stack_id)->toBeNull();
        expect($user->email_verified_at)->toBeNull();
        expect($user->tokens()->count())->toBe(0);
    });
});

describe('CreateStack action', function (): void {
    it('creates a workspace for a user without a stack', function (): void {
        $user = User::factory()->create(['stack_id' => null]);

        $result = app(CreateStack::class)->handle(
            $user,
            CreateStackData::from(['stack_name' => 'Acme Corp']),
        );

        expect($result->stack->name)->toBe('Acme Corp');
        expect($user->fresh()->stack->public_id)->toBe($result->stack->public_id);
        expect($user->fresh()->isStackAdmin())->toBeTrue();
    });
});

describe('InviteStackUser action', function (): void {
    it('creates a pending invite for an email', function (): void {
        Notification::fake();
        $fixture = stackFixture();
        $email = uniqid().'@Invite.test';

        $result = app(InviteStackUser::class)->handle(
            $fixture['admin'],
            InviteStackUserData::from(['email' => $email]),
        );

        expect($result->email)->toBe(strtolower($email));
        expect(StackInvite::query()->where('email', strtolower($email))->pending()->exists())->toBeTrue();
    });

    it('emails the invite with a link to sign up or log in', function (bool $hasAccount, string $routeName): void {
        Notification::fake();
        $fixture = stackFixture();
        $email = uniqid().'@Invitee.test';
        if ($hasAccount) {
            User::factory()->create(['stack_id' => null, 'email' => $email]);
        }

        app(InviteStackUser::class)->handle($fixture['admin'], InviteStackUserData::from(['email' => $email]));

        Notification::assertSentOnDemandOnce(
            StackInviteNotification::class,
            fn (StackInviteNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === strtolower($email)
                && $notification->toMail($notifiable)->actionUrl === route($routeName),
        );
    })->with([
        'new to kviqi' => [false, 'register'],
        'has an account' => [true, 'login'],
    ]);

    it('rejects inviting an existing stack member', function (): void {
        $fixture = stackFixture();
        $email = uniqid().'@member.test';
        $member = User::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'email' => $email,
        ]);

        expectValidationError(
            fn () => app(InviteStackUser::class)->handle(
                $fixture['admin'],
                InviteStackUserData::from(['email' => $member->email]),
            ),
            'email',
        );
    });

    it('refuses to invite a connected tool', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $tool = User::factory()->integration()->create();

        expectValidationError(fn () => app(InviteStackUser::class)->handle($admin, InviteStackUserData::from([
            'email' => $tool->email,
            'stack_role' => 'member',
        ])), 'email');
    });

    it('refuses to invite an agent', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $agent = User::factory()->agent()->create();

        expect(fn () => app(InviteStackUser::class)->handle($admin, InviteStackUserData::from([
            'email' => $agent->email,
            'stack_role' => 'member',
        ])))->toThrow(ValidationException::class);
    });
});

describe('AcceptStackInvite action', function (): void {
    it('neither shows nor accepts an invite until the email address is verified', function (): void {
        $fixture = stackFixture();
        $invitee = User::factory()->unverified()->create(['stack_id' => null, 'email' => uniqid().'@unverified.test']);
        $invite = StackInvite::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'invited_by' => $fixture['admin']->id,
            'email' => $invitee->email,
        ]);

        expect(app(ListPendingStackInvites::class)->handle($invitee))->toBeEmpty();
        expectValidationError(fn () => app(AcceptStackInvite::class)->handle($invitee, $invite), 'invite');
        expect($invitee->fresh()->stack_id)->toBeNull();
    });

    it('joins the invited user to the stack', function (): void {
        $fixture = stackFixture();
        $email = uniqid().'@invitee.test';
        $invitee = User::factory()->create([
            'stack_id' => null,
            'email' => $email,
        ]);
        $invite = StackInvite::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'invited_by' => $fixture['admin']->id,
            'email' => strtolower($email),
            'stack_role' => StackRole::Member,
        ]);

        app(AcceptStackInvite::class)->handle($invitee, $invite);

        expect($invitee->fresh()->stack_id)->toBe($fixture['stack']->id);
        expect($invite->fresh()->accepted_at)->not->toBeNull();
    });

    it('rejects accepting an invite for a different email', function (): void {
        $fixture = stackFixture();
        $inviteEmail = uniqid().'@invitee.test';
        $otherEmail = uniqid().'@other.test';
        $user = User::factory()->create(['stack_id' => null, 'email' => $otherEmail]);
        $invite = StackInvite::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'invited_by' => $fixture['admin']->id,
            'email' => strtolower($inviteEmail),
        ]);

        expectValidationError(
            fn () => app(AcceptStackInvite::class)->handle($user, $invite),
            'invite',
        );
    });
});
