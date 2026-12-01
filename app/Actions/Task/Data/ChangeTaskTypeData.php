<?php

namespace App\Actions\Task\Data;

use App\Enums\TaskType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ChangeTaskTypeData extends Data
{
    public function __construct(
        public readonly TaskType $type,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'type' => ['bail', 'required', 'string', 'in:bug,task,idea,notes'],
        ];
    }
}
