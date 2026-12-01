<?php

namespace App\Actions\Activity\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which lines "Clear all" clears.
 */
#[TypeScript]
class ArchiveAllActivityData extends Data
{
    /** The most lines one "Clear all" can name. */
    public const int MAX_IDS = 200;

    /**
     * @param  bool|null  $from_agent  true for only lines agents caused, false for only people's, null for all
     * @param  list<string>|null  $ids  only these lines, such as the updates the For you page shows; null for all
     */
    public function __construct(
        public readonly ?bool $from_agent = null,
        public readonly ?array $ids = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'from_agent' => ['sometimes', 'nullable', 'boolean'],
            'ids' => ['sometimes', 'nullable', 'array', 'max:'.self::MAX_IDS],
            'ids.*' => ['string', 'max:64'],
        ];
    }
}
