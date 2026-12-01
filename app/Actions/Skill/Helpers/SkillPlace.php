<?php

namespace App\Actions\Skill\Helpers;

use App\Enums\SkillLevel;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where a skill belongs: a whole workspace (stack), one project, or one agent. A skill's name is
 * unique in its place.
 */
final readonly class SkillPlace
{
    private function __construct(
        public int $stackId,
        public ?Container $project = null,
        public ?AiAgent $agent = null,
    ) {}

    public static function workspace(int $stackId): self
    {
        return new self($stackId);
    }

    public static function project(Container $project): self
    {
        return new self((int) $project->stack_id, project: $project);
    }

    public static function agent(AiAgent $agent): self
    {
        return new self((int) $agent->stack_id, agent: $agent);
    }

    public function level(): SkillLevel
    {
        return match (true) {
            $this->agent !== null => SkillLevel::Agent,
            $this->project !== null => SkillLevel::Project,
            default => SkillLevel::Workspace,
        };
    }

    /**
     * The columns that put a skill here.
     *
     * @return array{stack_id: int, container_id: int|null, agent_id: int|null}
     */
    public function attributes(): array
    {
        return [
            'stack_id' => $this->stackId,
            'container_id' => $this->project?->id,
            'agent_id' => $this->agent?->id,
        ];
    }

    /**
     * The skills in this place.
     *
     * @return Builder<Skill>
     */
    public function skills(): Builder
    {
        return Skill::query()->withoutGlobalScope('stack')->where($this->attributes());
    }
}
