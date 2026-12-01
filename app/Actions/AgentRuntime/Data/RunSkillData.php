<?php

namespace App\Actions\AgentRuntime\Data;

use App\Models\Skill;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A skill a run gets from kviqi, which the runtime writes out as a `SKILL.md` folder. */
#[TypeScript]
class RunSkillData extends Data
{
    /**
     * @param  array<int, RunSkillFileData>  $files
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly string $instructions,
        #[DataCollectionOf(RunSkillFileData::class)]
        public readonly array $files,
    ) {}

    public static function fromModel(Skill $skill): self
    {
        return new self(
            name: $skill->name,
            description: $skill->description,
            instructions: $skill->instructions,
            files: RunSkillFileData::collect($skill->files),
        );
    }
}
