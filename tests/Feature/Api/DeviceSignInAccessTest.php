<?php

use App\Actions\Instance\GetInstance;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

describe('desktop sign-in over HTTP', function (): void {
    it('signs in the desktop app as the person who approves the code', function (): void {
        $user = User::factory()->create(['stack_id' => null]);

        $started = $this->postJson('/api/v1/auth/device/start', ['device_name' => 'Studio Mac'])
            ->assertCreated()
            ->json();

        $this->actingAs($user)
            ->get('/device?code='.$started['user_code'])
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('device/approve')
                ->where('sign_in.device_name', 'Studio Mac'));

        $this->post('/device', ['user_code' => $started['user_code']])
            ->assertRedirect(route('device.show'));

        $this->app['auth']->forgetGuards();

        $token = $this->postJson('/api/v1/auth/device/poll', ['device_code' => $started['device_code']])
            ->assertSuccessful()
            ->assertJsonPath('approved', true)
            ->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('email', $user->email);
    });

    it('redirects a guest on the approval page to the login page', function (): void {
        $this->get('/device?code=ABCDEFGH')->assertRedirect(route('login'));
        $this->post('/device', ['user_code' => 'ABCDEFGH'])->assertRedirect(route('login'));
    });

    it('signs the desktop app out by deleting its own token', function (): void {
        $token = User::factory()->create()->createToken('kviqi desktop')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/auth/token')->assertNoContent();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    });

    it('tells the desktop app the API version and the oldest app it supports', function (): void {
        $this->getJson('/api/v1/instance')
            ->assertOk()
            ->assertJsonPath('api_version', GetInstance::API_VERSION)
            ->assertJsonPath('min_desktop_version', GetInstance::MIN_DESKTOP_VERSION);
    });
});
