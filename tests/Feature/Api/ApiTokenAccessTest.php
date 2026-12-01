<?php

use App\Models\User;

describe('API token access', function (): void {
    it('allows a full-access token on the general API', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('full')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
    });

    it('rejects a scoped token on the general API', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('scoped', ['task:read'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
        $this->withToken($token)->postJson('/api/v1/api-tokens', ['name' => 'minted'])->assertForbidden();
    });

    it('rejects an expired token', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('expired', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    });

    it('rate limits token issuing', function (): void {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/token', [
                'email' => 'nobody@example.com',
                'password' => 'wrong-password',
                'device_name' => 'test',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/token', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
            'device_name' => 'test',
        ])->assertTooManyRequests();
    });

    it('rate limits registration', function (): void {
        foreach (range(1, 6) as $attempt) {
            $this->postJson('/api/v1/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/v1/register', [])->assertTooManyRequests();
    });
});
