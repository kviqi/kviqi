<?php

namespace Database\Factories;

use App\Models\TaskComment;
use App\Models\TaskCommentMention;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskCommentMention>
 */
class TaskCommentMentionFactory extends Factory
{
    protected $model = TaskCommentMention::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_comment_id' => TaskComment::factory(),
            'mentioned_user_id' => User::factory(),
        ];
    }
}
