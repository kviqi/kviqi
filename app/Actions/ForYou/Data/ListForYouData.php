<?php

namespace App\Actions\ForYou\Data;

use App\Enums\ForYouView;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which slice of the For you page to list, and optionally only what is about one project.
 */
#[TypeScript]
class ListForYouData extends Data
{
    /**
     * @param  string|null  $project  a project's public id
     */
    public function __construct(
        public readonly ForYouView $view = ForYouView::Everything,
        public readonly ?string $project = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'view' => ['sometimes', Rule::enum(ForYouView::class)],
            'project' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
