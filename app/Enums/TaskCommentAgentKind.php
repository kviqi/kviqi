<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent's comment is, when it is more than an answer: a question it stopped to ask, or its plan
 * for the task before it writes code.
 */
#[TypeScript]
enum TaskCommentAgentKind: string
{
    case Question = 'question';
    case Plan = 'plan';
}
