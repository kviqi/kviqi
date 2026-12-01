<?php

namespace App\Actions\ApiRuntime\Helpers;

use App\Models\AiRunAttempt;
use Carbon\CarbonInterface;
use Laravel\Ai\Responses\Data\Usage;

/**
 * Keeps one run on an API machine inside its limits (`ApiRunLimits`): checked before each step
 * the model takes (`MeteredTextGateway`) and each tool it calls (`ApiRunTool`), it stops the run
 * with `ApiRunStopped` once it was cancelled, ran out of time or tool calls, or reached its cost
 * cap. It also adds up what the run used.
 */
class ApiRunGuard
{
    public Usage $usage;

    public int $toolCalls = 0;

    private readonly CarbonInterface $startedAt;

    public function __construct(
        private readonly AiRunAttempt $attempt,
        private readonly ApiRunCost $cost,
        public readonly string $model,
        private readonly float $costCapUsd,
    ) {
        $this->usage = new Usage;
        $this->startedAt = now();
    }

    /**
     * @throws ApiRunStopped
     */
    public function beforeStep(): void
    {
        $this->stopIfCancelled();

        if ($this->startedAt->diffInSeconds(now()) >= ApiRunLimits::MAX_SECONDS) {
            throw new ApiRunStopped('time_limit', 'Stopped after '.intdiv(ApiRunLimits::MAX_SECONDS, 60).' minutes, the most a run may take.');
        }

        if ($this->cost->of($this->model, $this->usage, orUnknownPrice: true) >= $this->costCapUsd) {
            throw new ApiRunStopped('cost_limit', sprintf('Stopped at its cost cap of $%.2f.', $this->costCapUsd));
        }
    }

    public function afterStep(Usage $usage): void
    {
        $this->usage = $this->usage->add($usage);
    }

    /**
     * @throws ApiRunStopped
     */
    public function beforeToolCall(): void
    {
        $this->stopIfCancelled();

        if (++$this->toolCalls > ApiRunLimits::MAX_TOOL_CALLS) {
            throw new ApiRunStopped('tool_limit', 'Stopped after '.ApiRunLimits::MAX_TOOL_CALLS.' tool calls, the most a run may make.');
        }
    }

    /**
     * What the run used, as a run reports it: tokens, tool calls and, when the model has a
     * price, `total_cost_usd`.
     *
     * @return array<string, mixed>
     */
    public function report(): array
    {
        return array_filter([
            ...$this->usage->toArray(),
            'tool_calls' => $this->toolCalls,
            'model' => $this->model,
            'total_cost_usd' => $this->cost->of($this->model, $this->usage),
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @throws ApiRunStopped
     */
    private function stopIfCancelled(): void
    {
        if ($this->attempt->newQuery()->withoutGlobalScopes()->whereKey($this->attempt->id)->whereNotNull('finished_at')->exists()) {
            throw new ApiRunStopped('cancelled', 'Cancelled.');
        }
    }
}
