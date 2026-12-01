<?php

namespace Database\Factories;

use App\Enums\TaskAgentState;
use App\Models\AiAgent;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiTaskAgentState>
 */
class AiTaskAgentStateFactory extends Factory
{
    /**
     * Define the model's default state: an agent waiting for an answer on a task.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'agent_id' => AiAgent::factory(),
            'stack_id' => fn (array $attributes) => AiAgent::query()->withoutGlobalScope('stack')->whereKey($attributes['agent_id'])->value('stack_id'),
            'state' => TaskAgentState::WaitingForAnswer,
            'comment_id' => fn (array $attributes) => TaskComment::factory()->create(['task_id' => $attributes['task_id']])->id,
            'waiting_for_user_id' => null,
            'run_id' => null,
        ];
    }
}
