<?php

namespace App\Actions\Repository\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class LinkContainerRepositoryData extends Data
{
    public function __construct(
        public readonly string $repository_public_id,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'repository_public_id' => ['required', 'string', 'max:10'],
        ];
    }
}
