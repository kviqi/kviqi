<?php

use App\Actions\ApiRuntime\Helpers\ApiRunLimits;
use App\Actions\ApiRuntime\StartDueApiWork;
use App\Enums\AgentFollowUpStatus;
use App\Enums\AgentRunStatus;
use App\Jobs\RunApiAgentJob;
use App\Models\AiFollowUp;
use App\Models\AiRun;
use Illuminate\Support\Facades\Queue;

describe('starting due work on API machines', function (): void {
    it('starts a due follow-up of an agent on an API machine, which runs straight away', function (): void {
        $fixture = apiMachineFixture();
        Queue::fake();
        $followUp = AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create(['note' => 'Check the parcel.']);

        $queued = app(StartDueApiWork::class)->handle();

        $run = AiRun::query()->where('agent_id', $fixture['agent']->id)->sole();
        expect($queued)->toBe(1)
            ->and($run->prompt)->toBe('Follow up: Check the parcel.')
            ->and($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Started);
        Queue::assertPushedOn('agents', RunApiAgentJob::class, fn (RunApiAgentJob $job): bool => $job->runId === $run->id);
    });

    it('leaves due work for the next minute while the machine runs its most runs at once', function (): void {
        $fixture = apiMachineFixture();
        Queue::fake();
        AiRun::factory()->count(ApiRunLimits::MAX_RUNNING_PER_MACHINE)->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'runtime_id' => $fixture['machine']->id,
            'status' => AgentRunStatus::Running,
        ]);
        $followUp = AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();

        expect(app(StartDueApiWork::class)->handle())->toBe(0)
            ->and($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Scheduled);
    });

    it('leaves machines that sync to their own syncs', function (): void {
        $fixture = agentTaskFixture();
        Queue::fake();
        $followUp = AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();

        app(StartDueApiWork::class)->handle();

        expect($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Scheduled);
    });
});
