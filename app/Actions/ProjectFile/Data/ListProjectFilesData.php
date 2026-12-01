<?php

namespace App\Actions\ProjectFile\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Which of a project's files to list: by part of their name, or only those added on tasks. */
#[TypeScript]
class ListProjectFilesData extends Data
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly bool $attached_to_tasks = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'attached_to_tasks' => ['sometimes', 'boolean'],
        ];
    }
}
