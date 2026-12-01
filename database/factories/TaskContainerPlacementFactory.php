<?php

namespace Database\Factories;

use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskContainerPlacement>
 */
class TaskContainerPlacementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'container_id' => Container::factory(),
            'status_id' => Status::factory(),
            'sort_order' => 0,
        ];
    }
}
