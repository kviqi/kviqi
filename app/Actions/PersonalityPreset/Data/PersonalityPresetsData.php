<?php

namespace App\Actions\PersonalityPreset\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The personality presets to start an agent from: kviqi's own and the workspace's. */
#[TypeScript]
class PersonalityPresetsData extends Data
{
    /**
     * @param  list<PersonalityPresetData>  $built_in
     * @param  list<PersonalityPresetData>  $workspace  by name
     */
    public function __construct(
        public readonly array $built_in,
        public readonly array $workspace,
    ) {}
}
