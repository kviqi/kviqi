<?php

namespace App\Actions\ProjectFile\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Words to find in the files of the projects the person can see, or of one project. */
#[TypeScript]
class SearchProjectFilesData extends Data
{
    public function __construct(
        public readonly string $query,
        public readonly ?string $container_public_id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'query' => ['bail', 'required', 'string', 'min:2', 'max:200'],
            'container_public_id' => ['nullable', 'string', 'max:32'],
        ];
    }
}
