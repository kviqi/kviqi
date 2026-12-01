<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum AiProvider: string
{
    case Gemini = 'gemini';
    case OpenAI = 'openai';
    case Anthropic = 'anthropic';
    case OpenRouter = 'openrouter';
}
