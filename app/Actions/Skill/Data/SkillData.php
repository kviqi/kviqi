<?php

namespace App\Actions\Skill\Data;

use App\Actions\Task\Data\TaskAssigneeData;
use App\Enums\SkillLevel;
use App\Models\Skill;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A skill as someone sees it, with whether they may change it. */
#[TypeScript]
class SkillData extends Data
{
    /**
     * @param  list<array{path: string, content: string}>  $files
     * @param  string|null  $project  the project id, for a project's skill
     * @param  string|null  $agent  the agent id, for an agent's own skill
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly string $description,
        public readonly string $instructions,
        public readonly array $files,
        public readonly SkillLevel $level,
        public readonly ?string $project,
        public readonly ?string $agent,
        public readonly ?TaskAssigneeData $creator,
        public readonly bool $can_edit,
    ) {}

    /** Expects `creator`, and `container` or `agent` for a project's or an agent's skill, loaded. */
    public static function fromModel(Skill $skill, bool $canEdit): self
    {
        return new self(
            public_id: $skill->public_id,
            name: $skill->name,
            description: $skill->description,
            instructions: $skill->instructions,
            files: $skill->files,
            level: $skill->level(),
            project: $skill->container?->public_id,
            agent: $skill->agent?->public_id,
            creator: $skill->creator === null ? null : TaskAssigneeData::fromModel($skill->creator),
            can_edit: $canEdit,
        );
    }
}
