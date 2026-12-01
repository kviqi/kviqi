<?php

namespace Database\Factories;

use App\Actions\AgentRun\Helpers\GenerateAgentRunAttemptPublicId;
use App\Enums\AgentRunStatus;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRunAttempt>
 */
class AiRunAttemptFactory extends Factory
{
    /**
     * @var array<int|string, AiRun>
     */
    private array $runs = [];

    /**
     * Define the model's default state: a live attempt of a running run.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateAgentRunAttemptPublicId::class)->handle(),
            'run_id' => AiRun::factory()->state(['status' => AgentRunStatus::Running]),
            'stack_id' => fn (array $attributes) => $this->runFor($attributes)->stack_id,
            'runtime_id' => fn (array $attributes) => $this->runFor($attributes)->runtime_id
                ?? AiRuntime::factory()->create(['stack_id' => $attributes['stack_id']])->id,
            'status' => AgentRunStatus::Running,
            'started_at' => now(),
        ];
    }

    /**
     * An attempt of this run.
     */
    public function forRun(AiRun $run): static
    {
        return $this->state(fn (array $attributes) => [
            'run_id' => $run->id,
            'stack_id' => $run->stack_id,
        ]);
    }

    /**
     * An attempt that ended, as a finished, cancelled or fenced one does.
     */
    public function finished(AgentRunStatus $status = AgentRunStatus::Succeeded): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'finished_at' => now(),
        ]);
    }

    /**
     * The attempt's run, fetched once for both the stack and the runtime.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function runFor(array $attributes): AiRun
    {
        $runId = $attributes['run_id'];

        return $this->runs[$runId] ??= AiRun::query()->withoutGlobalScope('stack')->whereKey($runId)->firstOrFail();
    }
}
