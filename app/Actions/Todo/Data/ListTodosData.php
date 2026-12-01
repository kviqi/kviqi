<?php

namespace App\Actions\Todo\Data;

use App\Enums\TodoSort;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ListTodosData extends Data
{
    public function __construct(
        public readonly bool $include_completed = false,
        public readonly bool $include_snoozed = false,
        public readonly bool $only_snoozed = false,
        public readonly TodoSort $sort = TodoSort::Deadline,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'include_completed' => ['sometimes', 'boolean'],
            'include_snoozed' => ['sometimes', 'boolean'],
            'only_snoozed' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'string', 'in:deadline,created_at_asc,created_at_desc'],
        ];
    }
}
