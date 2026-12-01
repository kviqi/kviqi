<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class SyncTaskAssigneesData extends Data
{
    /**
     * @param  array<int, string>  $assignee_emails
     * @param  bool|null  $plan_first  whether the coding agents newly assigned plan the task with you before they work; null for each agent's own setting
     */
    public function __construct(
        public readonly string $container_public_id,
        public readonly array $assignee_emails,
        public readonly ?bool $plan_first = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['bail', 'required', 'string', 'size:8', 'exists:containers,public_id'],
            'assignee_emails' => ['present', 'array'],
            'assignee_emails.*' => ['required', 'string', 'email'],
            'plan_first' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}
