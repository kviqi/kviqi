<?php

namespace Database\Factories;

use App\Actions\Task\Helpers\GenerateTaskPublicId;
use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'container_id' => Container::factory(),
            'status_id' => Status::factory(),
            'team_id' => null,
            'type' => fake()->randomElement(TaskType::cases()),
            'title' => fake()->sentence(5),
            'description' => null,
            'due_date' => null,
            'time_estimate_minutes' => null,
            'sprint_points' => null,
            'priority' => null,
            'roi' => null,
            'sort_order' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Task $task): void {
            if ($task->public_id === null) {
                $task->public_id = app(GenerateTaskPublicId::class)->handle();
            }
        });
    }

    /** State: task type. */
    public function asTask(): static
    {
        return $this->state(['type' => TaskType::Task]);
    }

    /** State: bug type. */
    public function asBug(): static
    {
        return $this->state(['type' => TaskType::Bug]);
    }

    /** State: idea type. */
    public function asIdea(): static
    {
        return $this->state(['type' => TaskType::Idea]);
    }

    /** State: with priority. */
    public function withPriority(?TaskPriority $priority = null): static
    {
        return $this->state([
            'priority' => $priority ?? fake()->randomElement(TaskPriority::cases()),
        ]);
    }

    /** State: with ROI. */
    public function withRoi(?TaskRoi $roi = null): static
    {
        return $this->state([
            'roi' => $roi ?? fake()->randomElement(TaskRoi::cases()),
        ]);
    }

    /** State: with description and due date. */
    public function detailed(): static
    {
        return $this->state([
            'description' => fake()->paragraph(),
            'due_date' => fake()->dateTimeBetween('now', '+3 months')->format('Y-m-d'),
            'time_estimate_minutes' => fake()->numberBetween(30, 480),
            'sprint_points' => fake()->numberBetween(1, 13),
        ]);
    }
}
