<?php

namespace App\Actions\Container\Data;

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which tasks a saved view shows. Every list is optional; an empty filter matches every task.
 * Teams are stored by their stack key, which is the team's public identifier.
 */
#[TypeScript]
class ContainerTaskFilterData extends Data
{
    /**
     * @param  list<string>  $types
     * @param  list<string>  $team_keys
     * @param  list<string>  $priorities
     * @param  list<string>  $assignee_emails
     */
    public function __construct(
        public readonly array $types = [],
        public readonly array $team_keys = [],
        public readonly array $priorities = [],
        public readonly array $assignee_emails = [],
    ) {}

    public function isActive(): bool
    {
        return $this->types !== []
            || $this->team_keys !== []
            || $this->priorities !== []
            || $this->assignee_emails !== [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'types' => ['nullable', 'array'],
            'types.*' => ['bail', 'string', Rule::enum(TaskType::class)],
            'team_keys' => ['nullable', 'array'],
            'team_keys.*' => ['bail', 'string', 'max:50'],
            'priorities' => ['nullable', 'array'],
            'priorities.*' => ['bail', 'string', Rule::enum(TaskPriority::class)],
            'assignee_emails' => ['nullable', 'array'],
            'assignee_emails.*' => ['bail', 'string', 'email'],
        ];
    }
}
