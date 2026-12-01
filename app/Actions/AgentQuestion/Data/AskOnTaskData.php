<?php

namespace App\Actions\AgentQuestion\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The question a coding run asks on its task with `ask_on_task`, in Markdown.
 */
#[TypeScript]
class AskOnTaskData extends Data
{
    public const int MAX_QUESTION_LENGTH = 5000;

    public function __construct(
        public readonly string $question,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'question' => ['bail', 'required', 'string', 'max:'.self::MAX_QUESTION_LENGTH],
        ];
    }
}
