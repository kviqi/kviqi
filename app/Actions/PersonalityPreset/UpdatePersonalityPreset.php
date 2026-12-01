<?php

namespace App\Actions\PersonalityPreset;

use App\Actions\PersonalityPreset\Data\SavePersonalityPresetData;
use App\Actions\PersonalityPreset\Helpers\EnsurePersonalityPresetNameAvailable;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\PersonalityPreset;
use Illuminate\Validation\ValidationException;

class UpdatePersonalityPreset
{
    public function __construct(
        private readonly EnsurePersonalityPresetNameAvailable $ensureNameAvailable,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Change one of a workspace's presets. Agents made from it keep their instructions. Callers
     * check that the person may manage the workspace's presets.
     *
     * @throws ValidationException when another preset in the workspace has the new name
     */
    public function handle(PersonalityPreset $preset, SavePersonalityPresetData $data): PersonalityPreset
    {
        $this->ensureNameAvailable->handle($preset->stack_id, trim($data->name), ignoring: $preset->id);

        $preset->update(['name' => trim($data->name), 'instructions' => trim($data->instructions)]);
        $this->broadcastStackChange->forStackId($preset->stack_id, 'personality_preset', $preset->public_id);

        return $preset;
    }
}
