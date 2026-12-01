<?php

namespace App\Actions\Task\Data;

use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateTaskData extends Data
{
    /**
     * @param  array<int, string>|null  $assignee_emails
     * @param  array<int, string>|null  $stakeholder_emails
     * @param  list<string>|null  $tag_public_ids
     */
    public function __construct(
        public readonly string $container_public_id,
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
        public readonly ?array $tag_public_ids = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['bail', 'required', 'string', 'size:8', 'exists:containers,public_id'],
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
            'tag_public_ids' => ['nullable', 'array'],
            'tag_public_ids.*' => ['bail', 'required', 'string', 'size:10', 'distinct', 'exists:tags,public_id'],
        ];
    }
}
