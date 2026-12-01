<?php

namespace App\Ai\Agents;

use App\Actions\ApiRuntime\Helpers\ApiRunLimits;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * A kviqi agent's run on an API machine (`RunApiAgent`): the run's instructions and the tools it
 * may call. Its steps outnumber the tool calls a run may make, so the run's guard, which says
 * why it stopped, ends a run that calls too many, before the loop runs out of steps.
 */
class ApiRunAgent implements Agent, HasTools
{
    use Promptable;

    /**
     * @param  list<Tool>  $tools
     */
    public function __construct(
        private readonly string $instructions,
        private readonly array $tools,
    ) {}

    public function instructions(): Stringable|string
    {
        return $this->instructions;
    }

    /**
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return $this->tools;
    }

    public function maxSteps(): int
    {
        return ApiRunLimits::MAX_TOOL_CALLS + 2;
    }

    public function maxTokens(): int
    {
        return ApiRunLimits::MAX_OUTPUT_TOKENS;
    }
}
