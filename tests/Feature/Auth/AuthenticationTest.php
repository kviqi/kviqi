<?php

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\CreateAgentData;
use App\Models\AiAgent;
use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

test('created agents get a password nobody knows', function () {
    $admin = User::factory()->stackAdmin()->create();
    $machine = [
        'runtime_public_id' => AiRuntime::factory()->ownedBy($admin)->create()->public_id,
        'tool' => 'pretend',
    ];

    $first = app(CreateAgent::class)->handle($admin, CreateAgentData::from(['name' => 'First '.uniqid(), 'kind' => 'coding', ...$machine]));
    $second = app(CreateAgent::class)->handle($admin, CreateAgentData::from(['name' => 'Second '.uniqid(), 'kind' => 'coding', ...$machine]));

    $firstUser = AiAgent::where('public_id', $first->public_id)->firstOrFail()->user;
    $secondUser = AiAgent::where('public_id', $second->public_id)->firstOrFail()->user;
    expect($firstUser->password)->not->toBe($secondUser->password);

    $this->post(route('login.store'), ['email' => $firstUser->email, 'password' => 'password']);

    $this->assertGuest();
});

test('agents and connected tools cannot sign in, even with the right password', function (string $kind) {
    $user = User::factory()->{$kind}()->create(['password' => 'password']);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
})->with(['agent', 'integration']);
