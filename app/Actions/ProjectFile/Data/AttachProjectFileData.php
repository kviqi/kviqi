<?php

namespace App\Actions\ProjectFile\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a file shows besides its project: on a task in the project, and optionally one of its
 * comments. No task takes it off the task it was on.
 */
#[TypeScript]
class AttachProjectFileData extends Data
{
    public function __construct(
        public readonly ?string $task_public_id = null,
        public readonly ?string $comment_public_id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'task_public_id' => ['nullable', 'string', 'max:32', 'required_with:comment_public_id'],
            'comment_public_id' => ['nullable', 'string', 'max:32'],
        ];
    }
}
