<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an agent is with a task between runs: waiting for an answer to its question, or
 * planning it with the person, who answers in the plan's thread or starts the work.
 */
#[TypeScript]
enum TaskAgentState: string
{
    case WaitingForAnswer = 'waiting_for_answer';
    case Planning = 'planning';
}
