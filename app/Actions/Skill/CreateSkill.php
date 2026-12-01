<?php

namespace App\Actions\Skill;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Skill\Data\SaveSkillData;
use App\Actions\Skill\Helpers\EnsureSkillNameAvailable;
use App\Actions\Skill\Helpers\GenerateSkillPublicId;
use App\Actions\Skill\Helpers\SkillPlace;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateSkill
{
    public function __construct(
        private readonly GenerateSkillPublicId $generatePublicId,
        private readonly EnsureSkillNameAvailable $ensureNameAvailable,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Make a skill in `place`: the whole workspace, one project or one agent. Callers check that
     * the person may (`SkillPolicy::create`).
     *
     * @throws ValidationException when the place already has a skill of that name
     */
    public function handle(User $creator, SkillPlace $place, SaveSkillData $data): Skill
    {
        $this->ensureNameAvailable->handle($place, $data->name);

        $skill = Skill::create([
            'public_id' => $this->generatePublicId->handle(),
            'created_by' => $creator->id,
            ...$place->attributes(),
            ...$data->skillAttributes(),
        ]);
        $this->broadcastStackChange->forStackId($place->stackId, 'skill', $skill->public_id);

        return $skill;
    }
}
