<?php

namespace Database\Factories;

use App\Actions\AgentApproval\Helpers\CanonicalAgentAction;
use App\Actions\AgentApproval\Helpers\GenerateAgentApprovalPublicId;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Approvals hold their action in canonical form with its hash, as `ProposeAgentAction` stores them.
 *
 * @extends Factory<AiApproval>
 */
class AiApprovalFactory extends Factory
{
    /**
     * Define the model's default state: a pending proposal of one subtask on a new task.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateAgentApprovalPublicId::class)->handle(),
            'run_id' => AiRun::factory(),
            'requested_by' => fn (array $attributes) => AiRun::query()->withoutGlobalScope('stack')->whereKey($attributes['run_id'])->value('requested_by'),
            'agent_id' => fn (array $attributes) => AiRun::query()->withoutGlobalScope('stack')->whereKey($attributes['run_id'])->value('agent_id'),
            'kind' => AgentApprovalKind::CreateSubtasks,
            'action' => fn () => self::subtasksAction(Task::factory()->create(), [fake()->sentence(4)]),
            'action_hash' => fn (array $attributes) => app(CanonicalAgentAction::class)->hash($attributes['action']),
            'status' => AgentApprovalStatus::Pending,
            'decided_by' => null,
            'decided_at' => null,
            'expires_at' => now()->addDays(AiApproval::EXPIRES_AFTER_DAYS),
            'result_message' => null,
        ];
    }

    /**
     * An approval proposed by this run, for its requester and agent.
     */
    public function forRun(AiRun $run): static
    {
        return $this->state(fn (): array => [
            'run_id' => $run->id,
            'requested_by' => $run->requested_by,
            'agent_id' => $run->agent_id,
        ]);
    }

    /**
     * A proposal to create subtasks with these titles under the task.
     *
     * @param  list<string>  $titles
     */
    public function createSubtasks(Task $task, array $titles = ['First step', 'Second step']): static
    {
        return $this->state(fn (): array => [
            'kind' => AgentApprovalKind::CreateSubtasks,
            'action' => self::subtasksAction($task, $titles),
        ]);
    }

    /**
     * A proposal to move the task to this status.
     */
    public function changeTaskStatus(Task $task, Status $toStatus): static
    {
        return $this->state(function () use ($task, $toStatus): array {
            $task->loadMissing('status');

            return [
                'kind' => AgentApprovalKind::ChangeTaskStatus,
                'action' => app(CanonicalAgentAction::class)->normalize([
                    'task' => ['id' => $task->id, 'public_id' => $task->public_id, 'title' => $task->title],
                    'from_status' => ['id' => $task->status->id, 'name' => $task->status->name],
                    'to_status' => ['id' => $toStatus->id, 'name' => $toStatus->name],
                ]),
            ];
        });
    }

    /**
     * A proposal to create tasks with these titles in the container.
     *
     * @param  list<string>  $titles
     */
    public function createTasks(Container $container, array $titles = ['First task', 'Second task']): static
    {
        return $this->state(fn (): array => [
            'kind' => AgentApprovalKind::CreateTasks,
            'action' => app(CanonicalAgentAction::class)->normalize([
                'container' => ['id' => $container->id, 'public_id' => $container->public_id, 'name' => $container->name],
                'tasks' => array_map(fn (string $title): array => ['title' => $title, 'description' => null], $titles),
            ]),
        ]);
    }

    /**
     * Still pending, but past its expiry.
     */
    public function lapsed(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }

    /**
     * Already decided with this status.
     */
    public function decided(AgentApprovalStatus $status = AgentApprovalStatus::Approved): static
    {
        return $this->state(fn (): array => [
            'status' => $status,
            'decided_by' => fn (array $attributes) => $attributes['requested_by'],
            'decided_at' => now(),
        ]);
    }

    /**
     * @param  list<string>  $titles
     * @return array<string, mixed>
     */
    private static function subtasksAction(Task $task, array $titles): array
    {
        return app(CanonicalAgentAction::class)->normalize([
            'task' => ['id' => $task->id, 'public_id' => $task->public_id, 'title' => $task->title],
            'subtasks' => array_map(fn (string $title): array => ['title' => $title, 'description' => null], $titles),
        ]);
    }
}
