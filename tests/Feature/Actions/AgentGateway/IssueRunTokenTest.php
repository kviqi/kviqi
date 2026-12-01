<?php

use App\Actions\AgentGateway\IssueRunToken;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunToken;

describe('IssueRunToken action', function (): void {
    it('grants no tools to an agent of an unknown kind', function (): void {
        $run = AiRun::factory()->create(['agent_snapshot' => ['name' => 'Agent', 'kind' => 'retired']]);
        $attempt = AiRunAttempt::factory()->forRun($run)->create();

        $gateway = app(IssueRunToken::class)->handle($attempt, $run);

        expect($gateway->tools)->toBe([]);
        expect(AiRunToken::query()->where('attempt_id', $attempt->id)->sole()->tools)->toBe([]);
    });

    it('prunes only expired tokens', function (): void {
        $expired = AiRunToken::factory()->expired()->create();
        $live = AiRunToken::factory()->create();

        app(IssueRunToken::class)->pruneExpired();

        $this->assertModelMissing($expired);
        $this->assertModelExists($live);
    });
});
