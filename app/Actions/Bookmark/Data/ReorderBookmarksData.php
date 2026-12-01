<?php

namespace App\Actions\Bookmark\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ReorderBookmarksData extends Data
{
    /**
     * @param  list<string>  $bookmark_public_ids  the person's bookmarks in their new order
     */
    public function __construct(
        public readonly array $bookmark_public_ids,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'bookmark_public_ids' => ['present', 'array', 'max:200'],
            'bookmark_public_ids.*' => ['required', 'string', 'max:16', 'distinct'],
        ];
    }
}
