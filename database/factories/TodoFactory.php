<?php

namespace Database\Factories;

use App\Actions\Todo\Helpers\GenerateTodoPublicId;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Todo>
 */
class TodoFactory extends Factory
{
    protected $model = Todo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateTodoPublicId::class)->handle(),
            'user_id' => User::factory(),
            'task_id' => null,
            'task_comment_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'deadline' => fake()->optional()->date(),
            'todo_date' => fake()->optional()->date(),
            'remind_at' => null,
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'completed_at' => now(),
        ]);
    }

    public function snoozed(): static
    {
        return $this->state(fn (): array => [
            'remind_at' => now()->addDay(),
        ]);
    }

    public function linkedToTask(?Task $task = null): static
    {
        return $this->state(fn (): array => [
            'task_id' => $task?->id ?? Task::factory(),
            'task_comment_id' => null,
        ]);
    }

    public function linkedToComment(?TaskComment $comment = null): static
    {
        return $this->state(function () use ($comment): array {
            $comment ??= TaskComment::factory()->create();

            return [
                'task_id' => $comment->task_id,
                'task_comment_id' => $comment->id,
            ];
        });
    }
}
