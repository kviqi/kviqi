<?php

namespace App\Actions\AgentApproval\Data;

use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use Closure;
use DateTimeImmutable;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The changes an agent proposes to one task, through `propose_task_changes`. Each field left out
 * stays as it is. `status` is a status's name or key in the task's status set; `priority`, `roi`,
 * `due_date` (YYYY-MM-DD), `description`, `team`, `assignee` take `none` to clear them (and
 * `time_estimate_minutes` takes `0` or `none`, `sprint_points` takes `-1` or `none`, `tags` /
 * `assignees` / `stakeholders` take `[]` to clear them).
 */
#[TypeScript]
class ProposedTaskChangeData extends Data
{
    /**
     * What clears a nullable field.
     */
    public const string NONE = 'none';

    public const int MAX_DESCRIPTION_LENGTH = 65535;

    /**
     * @param  list<string>|null  $tags
     * @param  list<string>|null  $assignees
     * @param  list<string>|null  $stakeholders
     */
    public function __construct(
        public readonly string $task,
        public readonly ?string $title = null,
        public readonly ?string $description = null,
        public readonly ?string $status = null,
        public readonly ?string $priority = null,
        public readonly ?string $roi = null,
        public readonly ?string $due_date = null,
        public readonly ?int $time_estimate_minutes = null,
        public readonly ?int $sprint_points = null,
        public readonly ?string $team = null,
        public readonly ?array $tags = null,
        public readonly ?string $assignee = null,
        public readonly ?array $assignees = null,
        public readonly ?array $stakeholders = null,
        public readonly ?string $type = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'task' => ['bail', 'required', 'string', 'max:32'],
            'title' => ['nullable', 'string', 'max:'.ProposedSubtaskData::MAX_TITLE_LENGTH, 'not_regex:'.ProposedSubtaskData::CONTROL_CHARACTERS, self::nonBlankTitleRule(...)],
            'description' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPTION_LENGTH],
            'status' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'string', Rule::in([...array_column(TaskPriority::cases(), 'value'), self::NONE])],
            'roi' => ['nullable', 'string', Rule::in([...array_column(TaskRoi::cases(), 'value'), self::NONE])],
            'due_date' => ['nullable', 'string', self::dueDateRule(...)],
            'time_estimate_minutes' => ['nullable', 'integer', 'min:0'],
            'sprint_points' => ['nullable', 'integer', 'min:-1'],
            'team' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array', 'list', 'max:50'],
            'tags.*' => ['required', 'string', 'max:100'],
            'assignee' => ['nullable', 'string', 'max:255'],
            'assignees' => ['nullable', 'array', 'list', 'max:20'],
            'assignees.*' => ['required', 'string', 'max:255'],
            'stakeholders' => ['nullable', 'array', 'list', 'max:20'],
            'stakeholders.*' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', Rule::enum(TaskType::class)],
        ];
    }

    private static function nonBlankTitleRule(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && trim($value) === '') {
            $fail('The title cannot be blank.');
        }
    }

    /**
     * A due date is `none`, or a real date as YYYY-MM-DD, as `date_format:Y-m-d` checks it.
     */
    private static function dueDateRule(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === self::NONE || ! is_string($value)) {
            return;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            $fail("\"{$value}\" is not a date. Use YYYY-MM-DD, or \"".self::NONE.'" to clear it.');
        }
    }
}
