<?php

namespace App\Actions\Todo\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateTodoData extends Data
{
    public function __construct(
        public readonly ?string $title,
        public readonly ?string $description,
        public readonly ?string $deadline,
        public readonly ?string $todo_date,
        public readonly ?string $remind_at,
        public readonly ?string $task_public_id,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'title' => ['required_without:task_public_id', 'nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
            'todo_date' => ['nullable', 'date'],
            'remind_at' => ['nullable', 'date'],
            'task_public_id' => ['nullable', 'string', 'size:10', 'exists:tasks,public_id'],
        ];
    }
}
