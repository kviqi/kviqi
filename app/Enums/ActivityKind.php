<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What happened that a person is told about in their activity list.
 */
#[TypeScript]
enum ActivityKind: string
{
    case Assigned = 'assigned';
    case Mentioned = 'mentioned';
    case Replied = 'replied';
    case TaskDone = 'task_done';
    case AgentFinished = 'agent_finished';
    case AgentFailed = 'agent_failed';
    case AgentQuestion = 'agent_question';
    case AgentPlan = 'agent_plan';

    /**
     * The icon its toast shows.
     *
     * @return 'mention'|'agent'|'task'
     */
    public function toastIcon(): string
    {
        return match ($this) {
            self::Mentioned => 'mention',
            self::AgentFinished, self::AgentFailed, self::AgentQuestion, self::AgentPlan => 'agent',
            default => 'task',
        };
    }

    /**
     * Whether it waits on the person: an agent's question or plan, which the For you page lists
     * under "Needs you" until they clear it.
     */
    public function waitsOnYou(): bool
    {
        return $this === self::AgentQuestion || $this === self::AgentPlan;
    }
}
