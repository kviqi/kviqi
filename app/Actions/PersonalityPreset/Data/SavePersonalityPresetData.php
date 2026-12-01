<?php

namespace App\Actions\PersonalityPreset\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A workspace's personality preset as an admin writes it. */
#[TypeScript]
class SavePersonalityPresetData extends Data
{
    public const int MAX_INSTRUCTIONS_LENGTH = 10000;

    public function __construct(
        public readonly string $name,
        public readonly string $instructions,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'instructions' => ['required', 'string', 'max:'.self::MAX_INSTRUCTIONS_LENGTH],
        ];
    }
}
