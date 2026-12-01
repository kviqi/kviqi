<?php

namespace App\Enums;

use App\Actions\AgentRun\Helpers\ReadReviewVerdict;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum AgentKind: string
{
    case Coding = 'coding';
    case General = 'general';
    case CodeReview = 'code_review';

    /**
     * What this kind of agent is asked to do when it is assigned to a task.
     */
    public function assignmentPrompt(): string
    {
        return match ($this) {
            self::Coding => 'Do this task: change the code and run the tests. If you have no working copy, say how you would do it instead.',
            self::General => 'Do what this task asks, as your instructions and skills say. Say what you found, what you recommend, and what is still unclear.',
            self::CodeReview => 'Review the pull request on this task: say what is good, what is wrong and what you would change. If it has no pull request you can see, say so. '.ReadReviewVerdict::INSTRUCTION,
        };
    }

    /**
     * What this kind of agent is asked to do when a task moves into a lane it listens on. A coding
     * agent may be picking the task up again after a review, so it reads what was said since.
     */
    public function lanePrompt(string $lane): string
    {
        return match ($this) {
            self::Coding => "This task moved to {$lane}. Read it and its latest comments, including any review of its pull request, then do what is still needed: change the code and run the tests. If you have no working copy, say how you would do it instead.",
            default => $this->assignmentPrompt(),
        };
    }

    /**
     * The kviqi tools a run of this kind is granted on its run token. Only general agents get
     * the routine tools, since a routine needs a general agent. `AiRun::toolMode()` turns
     * `ask_on_task` off for runs that may not ask.
     *
     * @return list<GatewayTool>
     */
    public function gatewayTools(): array
    {
        return array_values(array_filter(
            GatewayTool::cases(),
            fn (GatewayTool $tool): bool => $this === self::General || ! $tool->isRoutineTool(),
        ));
    }
}
