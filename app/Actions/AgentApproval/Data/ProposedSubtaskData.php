<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One subtask or task an agent proposes, through `propose_subtasks` or `propose_tasks`, or one
 * task in the edited list a person approves with.
 */
#[TypeScript]
class ProposedSubtaskData extends Data
{
    public const int MAX_TITLE_LENGTH = 255;

    public const int MAX_DESCRIPTION_LENGTH = 10000;

    /**
     * Line breaks, tabs and other control characters, plus the invisible marks that reorder
     * text, none of which belong in a title.
     */
    public const string CONTROL_CHARACTERS = '/[\p{Cc}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';

    public function __construct(
        public readonly string $title,
        public readonly ?string $description = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'title' => ['bail', 'required', 'string', 'max:'.self::MAX_TITLE_LENGTH, 'not_regex:'.self::CONTROL_CHARACTERS],
            'description' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPTION_LENGTH],
        ];
    }

    /**
     * The tasks as an approval's action stores them, and as approving creates them.
     *
     * @param  array<int, self>  $tasks
     * @return list<array{title: string, description: string|null}>
     */
    public static function toStoredList(array $tasks): array
    {
        return array_values(array_map(fn (self $task): array => [
            'title' => $task->title,
            'description' => $task->description,
        ], $tasks));
    }
}
