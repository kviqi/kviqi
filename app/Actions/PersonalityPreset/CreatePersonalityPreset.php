<?php

namespace App\Actions\PersonalityPreset;

use App\Actions\PersonalityPreset\Data\SavePersonalityPresetData;
use App\Actions\PersonalityPreset\Helpers\EnsurePersonalityPresetNameAvailable;
use App\Actions\PersonalityPreset\Helpers\GeneratePersonalityPresetPublicId;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\PersonalityPreset;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreatePersonalityPreset
{
    public function __construct(
        private readonly GeneratePersonalityPresetPublicId $generatePublicId,
        private readonly EnsurePersonalityPresetNameAvailable $ensureNameAvailable,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Add a preset to the admin's workspace. Callers check that they may manage its presets.
     *
     * @throws ValidationException when the workspace already has a preset of that name
     */
    public function handle(User $admin, SavePersonalityPresetData $data): PersonalityPreset
    {
        $this->ensureNameAvailable->handle((int) $admin->stack_id, trim($data->name));

        $preset = PersonalityPreset::create([
            'public_id' => $this->generatePublicId->handle(),
            'stack_id' => $admin->stack_id,
            'created_by' => $admin->id,
            'name' => trim($data->name),
            'instructions' => trim($data->instructions),
        ]);
        $this->broadcastStackChange->forStackId($preset->stack_id, 'personality_preset', $preset->public_id);

        return $preset;
    }
}
