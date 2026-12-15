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
        public readonly ForYouView $view = ForYouView::Inbox,
        public readonly ?string $project = null,
    ) {}

    /** Where each list the page had before it became one inbox now is, so old links still open. */
    private const array EARLIER_VIEWS = [
        'everything' => 'inbox',
        'needs_you' => 'inbox',
        'unread' => 'inbox',
        'people' => 'inbox',
        'agents' => 'inbox',
        'today' => 'todos',
        'no_date' => 'todos',
        'upcoming' => 'later',
        'cleared' => 'done',
    ];

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $view = $properties['view'] ?? null;

        if (is_string($view) && isset(self::EARLIER_VIEWS[$view])) {
            $properties['view'] = self::EARLIER_VIEWS[$view];
        }

        return $properties;
    }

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
