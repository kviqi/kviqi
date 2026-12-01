<?php

namespace App\Actions\AgentRuntime\Helpers;

use App\Actions\AgentRuntime\Data\RunSkillData;
use App\Actions\Skill\Helpers\ResolveAgentSkills;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\Skill;
use App\Models\Task;

class RunSkills
{
    public function __construct(
        private readonly ResolveAgentSkills $resolveAgentSkills,
    ) {}

    /**
     * The skills the run's agent gets, as they are when a runtime claims the run: its own, its
     * project's and its workspace's, the most specific winning on a name clash. The project is
     * the run's scope when it has one, else the task's, or the conversation's when the
     * run answers in one. A routine's run also gets the built-in skills it names, at the lowest level.
     *
     * @return list<RunSkillData>
     */
    public function handle(AiRun $run): array
    {
        $projectId = match (true) {
            $run->scope_container_id !== null => $run->scope_container_id,
            $run->task_id !== null => Task::withoutGlobalScopes()->whereKey($run->task_id)->value('container_id'),
            $run->conversation_id !== null => Conversation::withoutGlobalScopes()->whereKey($run->conversation_id)->value('container_id'),
            default => null,
        };

        $builtInNames = $run->routine_id === null ? [] : array_values(array_map('strval', (array) ($run->context_snapshot['routine']['skills'] ?? [])));

        return array_values($this->resolveAgentSkills->forIds($run->stack_id, $run->agent_id, $projectId === null ? null : (int) $projectId, $builtInNames)
            ->map(fn (Skill $skill): RunSkillData => RunSkillData::fromModel($skill))
            ->all());
    }
}
