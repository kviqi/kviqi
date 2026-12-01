<?php

namespace Database\Factories;

use App\Enums\ReactionEmoji;
use App\Models\TaskComment;
use App\Models\TaskCommentReaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskCommentReaction>
 */
class TaskCommentReactionFactory extends Factory
{
    protected $model = TaskCommentReaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_comment_id' => TaskComment::factory(),
            'user_id' => User::factory(),
            'emoji' => fake()->randomElement(ReactionEmoji::cases()),
        ];
    }
}
