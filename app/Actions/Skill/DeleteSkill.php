<?php

namespace App\Actions\Skill;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Skill;

class DeleteSkill
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /** Delete a skill. Callers check that the person may (`SkillPolicy::delete`). */
    public function handle(Skill $skill): void
    {
        $skill->delete();
        $this->broadcastStackChange->forStackId($skill->stack_id, 'skill', $skill->public_id);
    }
}
