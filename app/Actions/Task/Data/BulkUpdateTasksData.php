<?php

namespace App\Actions\Task\Data;

use App\Enums\BulkTaskChange;
use App\Enums\TaskPriority;
use App\Enums\TaskType;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Make one change to several tasks of the container the person is looking at. `change` says
 * which, and only the fields for that change are read: a status key of that container, a type,
 * assignees to add or remove (people and agents by email), a due date, priority or points (null
 * clears it), tags to add or remove, or the container to move the tasks to or add them to.
 */
#[TypeScript]
class BulkUpdateTasksData extends Data
{
    /**
     * @param  list<string>  $task_public_ids
     * @param  list<string>|Optional  $add_assignee_emails
     * @param  list<string>|Optional  $remove_assignee_emails
     * @param  list<string>|Optional  $add_tag_public_ids
     * @param  list<string>|Optional  $remove_tag_public_ids
     */
    public function __construct(
        public readonly string $container_public_id,
        public readonly array $task_public_ids,
        public readonly BulkTaskChange $change,
        public readonly string|Optional $status_key = new Optional,
        public readonly TaskType|Optional $type = new Optional,
        public readonly array|Optional $add_assignee_emails = new Optional,
        public readonly array|Optional $remove_assignee_emails = new Optional,
        public readonly string|Optional|null $due_date = new Optional,
        public readonly TaskPriority|Optional|null $priority = new Optional,
        public readonly array|Optional $add_tag_public_ids = new Optional,
        public readonly array|Optional $remove_tag_public_ids = new Optional,
        public readonly int|Optional|null $points = new Optional,
        public readonly string|Optional $target_container_public_id = new Optional,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            ...BulkDeleteTasksData::rules($context),
            'change' => ['bail', 'required', Rule::enum(BulkTaskChange::class)],
            'status_key' => ['bail', 'required_if:change,status', 'string', 'max:64'],
            'type' => ['bail', 'required_if:change,type', Rule::enum(TaskType::class)],
            'add_assignee_emails' => ['sometimes', 'array', 'max:50'],
            'add_assignee_emails.*' => ['required', 'string', 'email', 'distinct'],
            'remove_assignee_emails' => ['sometimes', 'array', 'max:50'],
            'remove_assignee_emails.*' => ['required', 'string', 'email', 'distinct'],
            'due_date' => ['present_if:change,due_date', 'nullable', 'date'],
            'priority' => ['present_if:change,priority', 'nullable', Rule::enum(TaskPriority::class)],
            'add_tag_public_ids' => ['sometimes', 'array', 'max:50'],
            'add_tag_public_ids.*' => ['required', 'string', 'size:10', 'distinct'],
            'remove_tag_public_ids' => ['sometimes', 'array', 'max:50'],
            'remove_tag_public_ids.*' => ['required', 'string', 'size:10', 'distinct'],
            'points' => ['present_if:change,points', 'nullable', 'integer', 'min:0'],
            'target_container_public_id' => ['bail', 'required_if:change,move,add_to_container', 'string', 'size:8', 'exists:containers,public_id'],
        ];
    }
}
