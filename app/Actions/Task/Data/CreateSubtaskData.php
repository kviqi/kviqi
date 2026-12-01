<?php

namespace App\Actions\Task\Data;

use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class CreateSubtaskData extends Data
{
    /**
     * @param  array<int, string>|null  $assignee_emails
     * @param  array<int, string>|null  $stakeholder_emails
     */
    public function __construct(
        public readonly TaskType $type,
        public readonly string $title,
        public readonly ?string $description,
        public readonly ?string $due_date,
        public readonly ?string $status_key,
        public readonly ?int $time_estimate_minutes,
        public readonly ?int $sprint_points,
        public readonly ?TaskPriority $priority,
        public readonly ?TaskRoi $roi,
        public readonly ?string $team_key,
        public readonly ?array $assignee_emails,
        public readonly ?array $stakeholder_emails,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'type' => ['bail', 'required', 'string', 'in:bug,task,idea,notes'],
            'title' => ['bail', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'status_key' => ['nullable', 'string', 'max:64'],
            'time_estimate_minutes' => ['nullable', 'integer', 'min:1'],
            'sprint_points' => ['nullable', 'integer', 'min:0'],
            'priority' => ['nullable', 'string', 'in:low,medium,high,urgent'],
            'roi' => ['nullable', 'string', 'in:low,medium,high'],
            'team_key' => ['nullable', 'string', 'max:64'],
            'assignee_emails' => ['nullable', 'array'],
            'assignee_emails.*' => ['required', 'string', 'email'],
            'stakeholder_emails' => ['nullable', 'array'],
            'stakeholder_emails.*' => ['required', 'string', 'email'],
        ];
    }
}
