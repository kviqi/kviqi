<?php

namespace App\Actions\Skill\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The skills an agent gets: its own, and by name the workspace's and each project's. */
#[TypeScript]
class AgentSkillsData extends Data
{
    /**
     * @param  list<SkillData>  $own
     * @param  list<string>  $workspace
     * @param  list<ProjectSkillNamesData>  $projects
     */
    public function __construct(
        public readonly array $own,
        public readonly array $workspace,
        public readonly array $projects,
    ) {}
}
