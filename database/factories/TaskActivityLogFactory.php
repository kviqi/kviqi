<?php

namespace Database\Factories;

use App\Enums\TaskActivityEvent;
use App\Models\Task;
use App\Models\TaskActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskActivityLog>
 */
class TaskActivityLogFactory extends Factory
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
            'user_id' => null,
            'event' => TaskActivityEvent::Created,
            'from_status_id' => null,
            'from_status_name' => null,
            'from_status_type' => null,
            'to_status_id' => null,
            'to_status_name' => null,
            'to_status_type' => null,
            'from_container_id' => null,
            'to_container_id' => null,
            'created_at' => now(),
        ];
    }

    /** State: status changed event. */
    public function statusChanged(): static
    {
        return $this->state(['event' => TaskActivityEvent::StatusChanged]);
    }

    /** State: container moved event. */
    public function containerMoved(): static
    {
        return $this->state(['event' => TaskActivityEvent::ContainerMoved]);
    }

    /** State: deleted event. */
    public function deleted(): static
    {
        return $this->state(['event' => TaskActivityEvent::Deleted]);
    }

    /** State: secondary container attached event. */
    public function secondaryContainerAttached(): static
    {
        return $this->state(['event' => TaskActivityEvent::SecondaryContainerAttached]);
    }

    /** State: secondary container detached event. */
    public function secondaryContainerDetached(): static
    {
        return $this->state(['event' => TaskActivityEvent::SecondaryContainerDetached]);
    }

    /** State: secondary status changed event. */
    public function secondaryStatusChanged(): static
    {
        return $this->state(['event' => TaskActivityEvent::SecondaryStatusChanged]);
    }
}
