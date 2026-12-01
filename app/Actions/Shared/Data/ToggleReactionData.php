<?php

namespace App\Actions\Shared\Data;

use App\Enums\ReactionEmoji;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ToggleReactionData extends Data
{
    public function __construct(
        public readonly ReactionEmoji $emoji,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'emoji' => ['bail', 'required', 'string', 'in:'.implode(',', array_column(ReactionEmoji::cases(), 'value'))],
        ];
    }
}
