<?php

namespace App\Actions\Bookmark\Data;

use App\Enums\BookmarkKind;
use App\Enums\BookmarkTab;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AddBookmarkData extends Data
{
    /**
     * @param  BookmarkTab|null  $tab  the project tab to open, null for the target's own page
     */
    public function __construct(
        public readonly BookmarkKind $kind,
        public readonly string $target_public_id,
        public readonly ?BookmarkTab $tab = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'kind' => ['required', Rule::enum(BookmarkKind::class)],
            'target_public_id' => ['required', 'string', 'max:16'],
            'tab' => ['nullable', Rule::enum(BookmarkTab::class)],
        ];
    }
}
