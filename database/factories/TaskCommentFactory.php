<?php

namespace Database\Factories;

use App\Actions\TaskComment\Helpers\GenerateTaskCommentPublicId;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskComment>
 */
class TaskCommentFactory extends Factory
{
    protected $model = TaskComment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateTaskCommentPublicId::class)->handle(),
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'parent_id' => null,
            'body' => fake()->paragraph(),
            'edited_at' => null,
        ];
    }

    public function reply(?TaskComment $parent = null): static
    {
        return $this->state(function () use ($parent): array {
            $parent ??= TaskComment::factory()->create();

            return [
                'task_id' => $parent->task_id,
                'parent_id' => $parent->id,
            ];
        });
    }

    public function edited(): static
    {
        return $this->state(fn (): array => [
            'edited_at' => now(),
        ]);
    }
}
