<?php

namespace App\Actions\Tag\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SyncTaskTagsData extends Data
{
    /** @param list<string> $tag_public_ids */
    public function __construct(
        public readonly string $container_public_id,
        public readonly array $tag_public_ids,
    ) {}

    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['bail', 'required', 'string', 'size:8', 'exists:containers,public_id'],
            'tag_public_ids' => ['required', 'array'],
            'tag_public_ids.*' => ['bail', 'required', 'string', 'size:10', 'distinct', 'exists:tags,public_id'],
        ];
    }
}
