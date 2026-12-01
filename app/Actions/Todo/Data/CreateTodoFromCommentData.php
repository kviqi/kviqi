<?php

namespace App\Actions\Todo\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateTodoFromCommentData extends Data
{
    public function __construct(
        public readonly ?string $title = null,
        public readonly ?string $description = null,
        public readonly ?string $deadline = null,
        public readonly ?string $todo_date = null,
        public readonly ?string $remind_at = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
            'todo_date' => ['nullable', 'date'],
            'remind_at' => ['nullable', 'date'],
        ];
    }
}
