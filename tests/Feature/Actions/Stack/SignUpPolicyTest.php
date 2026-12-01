<?php

use App\Actions\Stack\CreateStack;
use App\Actions\Stack\Data\CreateStackData;
use App\Actions\Stack\Data\InviteStackUserData;
use App\Actions\Stack\Data\RegisterUserData;
use App\Actions\Stack\InviteStackUser;
use App\Actions\Stack\RegisterUser;
use App\Models\User;
use Illuminate\Validation\ValidationException;

function registerUser(string $email): User
{
    return app(RegisterUser::class)->handle(RegisterUserData::from([
        'name' => 'Jane Doe',
        'email' => $email,
        'password' => 'password123',
    ]));
}

describe('invite-only sign-up', function (): void {
    beforeEach(fn () => config(['app.signup' => 'invite_only']));

    it('lets an invited email sign up', function (): void {
        $fixture = stackFixture();
        $email = uniqid().'@invited.test';
        app(InviteStackUser::class)->handle($fixture['admin'], InviteStackUserData::from(['email' => $email]));

        expect(registerUser(strtoupper($email))->email)->toBe($email);
    });

    it('turns away an email without an invite', function (): void {
        expect(fn () => registerUser(uniqid().'@stranger.test'))
            ->toThrow(ValidationException::class, 'Sign-up here is by invite only.');
    });

    it('lets only platform admins create stacks once one exists', function (): void {
        stackFixture();
        $person = User::factory()->create(['stack_id' => null]);
        $platformAdmin = User::factory()->admin()->create(['stack_id' => null]);

        expect(fn () => app(CreateStack::class)->handle($person, CreateStackData::from(['stack_name' => 'Side project'])))
            ->toThrow(ValidationException::class, 'New stacks can\'t be created here.');

        expect(app(CreateStack::class)->handle($platformAdmin, CreateStackData::from(['stack_name' => 'Second team']))->stack->name)
            ->toBe('Second team');
    });
});

it('lets anyone sign up and create a stack when sign-up is open', function (): void {
    config(['app.signup' => 'open']);
    stackFixture();

    $user = registerUser(uniqid().'@open.test');

    expect(app(CreateStack::class)->handle($user, CreateStackData::from(['stack_name' => 'Own team']))->stack->name)
        ->toBe('Own team');
});

it('caps how many invites a stack sends in an hour', function (): void {
    $fixture = stackFixture();
    $invite = fn () => app(InviteStackUser::class)->handle($fixture['admin'], InviteStackUserData::from(['email' => uniqid().'@cap.test']));

    for ($sent = 0; $sent < InviteStackUser::INVITES_PER_HOUR; $sent++) {
        $invite();
    }

    expect($invite)->toThrow(ValidationException::class, 'Your stack has sent a lot of invites in the last hour.');
});
