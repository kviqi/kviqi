<?php

namespace App\Actions\AgentApproval\Data;

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use Closure;
use DateTimeImmutable;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The changes an agent proposes to one task, through `propose_task_changes`. Each field left out
 * stays as it is. `status` is a status's name or key in the task's status set; `priority`,
 * `due_date` (YYYY-MM-DD) and `assignee` take `none` to clear them; `assignee` is a person's or
 * agent's name or email, who becomes the task's only assignee.
 */
#[TypeScript]
class ProposedTaskChangeData extends Data
{
    /**
     * What clears a priority, due date or assignee.
     */
    public const string NONE = 'none';

    public function __construct(
        public readonly string $task,
        public readonly ?string $status = null,
        public readonly ?string $priority = null,
        public readonly ?string $due_date = null,
        public readonly ?string $assignee = null,
        public readonly ?string $type = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'task' => ['bail', 'required', 'string', 'max:32'],
            'status' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'string', Rule::in([...array_column(TaskPriority::cases(), 'value'), self::NONE])],
            'due_date' => ['nullable', 'string', self::dueDateRule(...)],
            'assignee' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', Rule::enum(TaskType::class)],
        ];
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
