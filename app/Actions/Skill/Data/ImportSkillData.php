<?php

namespace App\Actions\Skill\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Where a skill comes from: a dropped `SKILL.md`'s text, or a GitHub or skills.sh link. */
#[TypeScript]
class ImportSkillData extends Data
{
    public function __construct(
        public readonly ?string $skill_md = null,
        public readonly ?string $url = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'skill_md' => ['nullable', 'required_without:url', 'string', 'max:'.(SaveSkillData::MAX_INSTRUCTIONS_LENGTH + 2048)],
            'url' => ['nullable', 'required_without:skill_md', 'string', 'max:500'],
        ];
    }
}
