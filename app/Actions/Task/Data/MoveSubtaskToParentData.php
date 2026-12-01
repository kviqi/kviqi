<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class MoveSubtaskToParentData extends Data
{
    public function __construct(
        public readonly string $parent_task_public_id,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'parent_task_public_id' => ['bail', 'required', 'string', 'size:10'],
        ];
    }
}
