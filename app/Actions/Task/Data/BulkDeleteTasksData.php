<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Delete several tasks of the container the person is looking at.
 */
#[TypeScript]
class BulkDeleteTasksData extends Data
{
    /**
     * The most tasks one bulk change or delete takes.
     */
    public const int MAX_TASKS = 200;

    /**
     * @param  list<string>  $task_public_ids
     */
    public function __construct(
        public readonly string $container_public_id,
        public readonly array $task_public_ids,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['bail', 'required', 'string', 'size:8', 'exists:containers,public_id'],
            'task_public_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_TASKS],
            'task_public_ids.*' => ['required', 'string', 'size:10', 'distinct'],
        ];
    }
}
