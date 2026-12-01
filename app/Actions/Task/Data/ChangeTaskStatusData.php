<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class ChangeTaskStatusData extends Data
{
    public function __construct(
        public readonly string $status_key,
        public readonly ?bool $sync_subtasks = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'status_key' => ['bail', 'required', 'string', 'max:64'],
            'sync_subtasks' => ['nullable', 'boolean'],
        ];
    }
}
