<?php

namespace App\Actions\Skill;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Skill\Data\SaveSkillData;
use App\Actions\Skill\Helpers\EnsureSkillNameAvailable;
use App\Models\Skill;
use Illuminate\Validation\ValidationException;

class UpdateSkill
{
    public function __construct(
        private readonly EnsureSkillNameAvailable $ensureNameAvailable,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Change a skill in place. Callers check that the person may (`SkillPolicy::update`).
     *
     * @throws ValidationException when another skill in the same place has the new name
     */
    public function handle(Skill $skill, SaveSkillData $data): Skill
    {
        $this->ensureNameAvailable->handle($skill->loadMissing(['container', 'agent'])->place(), $data->name, ignoring: $skill->id);

        $skill->update($data->skillAttributes());
        $this->broadcastStackChange->forStackId($skill->stack_id, 'skill', $skill->public_id);

        return $skill;
    }
}
