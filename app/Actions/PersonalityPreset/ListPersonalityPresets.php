<?php

namespace App\Actions\PersonalityPreset;

use App\Actions\PersonalityPreset\Data\PersonalityPresetData;
use App\Actions\PersonalityPreset\Data\PersonalityPresetsData;
use App\Actions\PersonalityPreset\Helpers\BuiltInPersonalityPresets;
use App\Models\PersonalityPreset;
use App\Models\User;

class ListPersonalityPresets
{
    public function __construct(
        private readonly BuiltInPersonalityPresets $builtInPresets,
    ) {}

    /** kviqi's own presets, and the person's workspace's by name. */
    public function handle(User $user): PersonalityPresetsData
    {
        return new PersonalityPresetsData(
            built_in: $this->builtInPresets->all(),
            workspace: array_values(PersonalityPreset::query()
                ->withoutGlobalScope('stack')
                ->where('stack_id', $user->stack_id)
                ->orderBy('name')
                ->get()
                ->map(fn (PersonalityPreset $preset): PersonalityPresetData => PersonalityPresetData::fromModel($preset))
                ->all()),
        );
    }
}
