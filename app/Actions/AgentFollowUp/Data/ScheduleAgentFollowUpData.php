<?php

namespace App\Actions\AgentFollowUp\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * When and why an agent wants to come back, through the `schedule_follow_up` tool.
 * Give either `due_in_hours` or an ISO 8601 `due_at`, at most 90 days ahead.
 */
#[TypeScript]
class ScheduleAgentFollowUpData extends Data
{
    public const int MAX_DAYS_AHEAD = 90;

    public const int MAX_DUE_IN_HOURS = self::MAX_DAYS_AHEAD * 24;

    public const int MAX_NOTE_LENGTH = 1000;

    public function __construct(
        public readonly string $note,
        public readonly ?int $due_in_hours = null,
        public readonly ?string $due_at = null,
        public readonly ?string $task = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'note' => ['bail', 'required', 'string', 'max:'.self::MAX_NOTE_LENGTH],
            'due_in_hours' => ['nullable', 'bail', 'integer', 'min:1', 'max:'.self::MAX_DUE_IN_HOURS, 'required_without:due_at', 'prohibits:due_at'],
            'due_at' => ['nullable', 'bail', 'date', 'after:now', 'before_or_equal:'.now()->addDays(self::MAX_DAYS_AHEAD)->toIso8601String()],
            'task' => ['nullable', 'string', 'max:32'],
        ];
    }
}
