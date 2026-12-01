<?php

namespace App\Actions\PersonalityPreset;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\PersonalityPreset;

class DeletePersonalityPreset
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Delete a workspace's preset. Agents made from it keep their instructions. Callers check that
     * the person may manage the workspace's presets.
     */
    public function handle(PersonalityPreset $preset): void
    {
        $preset->delete();
        $this->broadcastStackChange->forStackId($preset->stack_id, 'personality_preset', $preset->public_id);
    }
}
