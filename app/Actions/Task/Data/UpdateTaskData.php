<?php

namespace App\Actions\Task\Data;

use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * Change a task. Every field is optional: a field left out keeps its current value,
 * so a client may send only what changed. A full payload works as before.
 */
class UpdateTaskData extends Data
{
    /**
     * @param  array<int, string>|null|Optional  $assignee_emails
     * @param  array<int, string>|null|Optional  $stakeholder_emails
     */
    public function __construct(
        public readonly string|Optional $container_public_id = new Optional,
        public readonly TaskType|Optional $type = new Optional,
        public readonly string|Optional $title = new Optional,
        public readonly string|Optional|null $description = new Optional,
        public readonly string|Optional|null $due_date = new Optional,
        public readonly string|Optional|null $status_key = new Optional,
        public readonly int|Optional|null $time_estimate_minutes = new Optional,
        public readonly int|Optional|null $sprint_points = new Optional,
        public readonly TaskPriority|Optional|null $priority = new Optional,
        public readonly TaskRoi|Optional|null $roi = new Optional,
        public readonly string|Optional|null $team_key = new Optional,
        public readonly array|Optional|null $assignee_emails = new Optional,
        public readonly array|Optional|null $stakeholder_emails = new Optional,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['bail', 'sometimes', 'required', 'string', 'size:8', 'exists:containers,public_id'],
            'type' => ['bail', 'sometimes', 'required', 'string', 'in:bug,task,idea,notes'],
            'title' => ['bail', 'sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'status_key' => ['sometimes', 'nullable', 'string', 'max:64'],
            'time_estimate_minutes' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'sprint_points' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'priority' => ['sometimes', 'nullable', 'string', 'in:low,medium,high,urgent'],
            'roi' => ['sometimes', 'nullable', 'string', 'in:low,medium,high'],
            'team_key' => ['sometimes', 'nullable', 'string', 'max:64'],
            'assignee_emails' => ['sometimes', 'nullable', 'array'],
            'assignee_emails.*' => ['required', 'string', 'email'],
            'stakeholder_emails' => ['sometimes', 'nullable', 'array'],
            'stakeholder_emails.*' => ['required', 'string', 'email'],
        ];
    }
}
