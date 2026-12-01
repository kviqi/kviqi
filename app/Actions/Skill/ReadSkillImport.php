<?php

namespace App\Actions\Skill;

use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Actions\Skill\Data\ImportedSkillData;
use App\Actions\Skill\Data\ImportSkillData;
use App\Actions\Skill\Data\SaveSkillData;
use App\Actions\Skill\Helpers\ReadGitHubSkill;
use App\Actions\Skill\Helpers\SkillLink;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReadSkillImport
{
    public function __construct(
        private readonly ReadGitHubSkill $readGitHubSkill,
        private readonly StackGitHubToken $stackGitHubToken,
    ) {}

    /**
     * Read a skill from a dropped `SKILL.md` or a GitHub or skills.sh link, without saving it, so
     * the person can look it over first: a skill is instructions agents follow.
     *
     * @throws ValidationException when it can't be read, or isn't a skill kviqi can keep
     */
    public function handle(User $person, ImportSkillData $data): ImportedSkillData
    {
        return $data->url === null
            ? new ImportedSkillData(SaveSkillData::fromSkillFile((string) $data->skill_md), skipped_files: [])
            : $this->readGitHubSkill->handle(SkillLink::parse($data->url), $this->stackGitHubToken->forStack((int) $person->stack_id));
    }
}
