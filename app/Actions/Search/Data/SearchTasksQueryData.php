<?php

namespace App\Actions\Search\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A search for tasks only, by `q`, inside one `container` (its public id) when one is given,
 * such as a routine's scope when picking the task it answers on.
 */
#[TypeScript]
class SearchTasksQueryData extends Data
{
    public function __construct(
        public readonly ?string $q = null,
        public readonly ?string $container = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string'],
            'container' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }
}
