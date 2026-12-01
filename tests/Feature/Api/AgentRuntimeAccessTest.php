<?php

use App\Actions\AgentRuntime\SyncRuntime;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * @return array{0: AiRuntime, 1: string}
 */
function runtimeWithToken(array $attributes = []): array
{
    $token = Str::random(64);

    return [AiRuntime::factory()->create([...$attributes, 'token_hash' => hash('sha256', $token)]), $token];
}

describe('runtime credentials', function (): void {
    it('exposes public instance information', function (): void {
        $this->getJson('/api/v1/instance')
            ->assertOk()
            ->assertJsonPath('protocol_version', SyncRuntime::PROTOCOL_VERSION);
    });

    it('requires a valid token to sync', function (): void {
        $this->postJson('/api/v1/agent-runtime/sync')->assertUnauthorized();
        $this->withToken('wrong')->postJson('/api/v1/agent-runtime/sync')->assertUnauthorized();
    });

    it('lets a runtime sync with its token', function (): void {
        [, $token] = runtimeWithToken();

        $this->withToken($token)->postJson('/api/v1/agent-runtime/sync', [
            'protocol' => SyncRuntime::PROTOCOL_VERSION,
            'daemon_version' => '0.1.0',
            'capacity' => 1,
        ])->assertSuccessful()->assertJsonPath('claims', [])->assertJsonPath('poll_after_seconds', 30);
    });

    it('refuses a revoked runtime', function (): void {
        [, $token] = runtimeWithToken(['revoked_at' => now()]);

        $this->withToken($token)->postJson('/api/v1/agent-runtime/sync')->assertUnauthorized();
    });

    it('does not accept a runtime token on the general API', function (): void {
        [, $token] = runtimeWithToken();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/v1/agent-runtimes')->assertUnauthorized();
    });

    it('does not accept a personal token on the sync endpoint', function (): void {
        $token = User::factory()->create()->createToken('personal')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/agent-runtime/sync')->assertUnauthorized();
    });

    it('hides a run from another stack', function (): void {
        $run = AiRun::factory()->create();
        $token = User::factory()->create(['stack_id' => Stack::factory()])->createToken('personal')->plainTextToken;

        $this->withToken($token)->getJson("/api/v1/agent-runs/{$run->public_id}")->assertNotFound();
        $this->withToken($token)->postJson("/api/v1/agent-runs/{$run->public_id}/cancel")->assertNotFound();
    });
});
