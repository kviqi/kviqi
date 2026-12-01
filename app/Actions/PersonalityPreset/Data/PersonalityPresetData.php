<?php

namespace App\Actions\PersonalityPreset\Data;

use App\Models\PersonalityPreset;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A personality preset: one of kviqi's own, or one the workspace keeps. */
#[TypeScript]
class PersonalityPresetData extends Data
{
    /**
     * @param  string|null  $public_id  null for one of kviqi's own
     */
    public function __construct(
        public readonly ?string $public_id,
        public readonly string $name,
        public readonly string $instructions,
    ) {}

    public static function fromModel(PersonalityPreset $preset): self
    {
        return new self($preset->public_id, $preset->name, $preset->instructions);
    }
}
