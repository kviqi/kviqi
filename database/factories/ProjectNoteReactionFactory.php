<?php

namespace Database\Factories;

use App\Enums\ReactionEmoji;
use App\Models\ProjectNote;
use App\Models\ProjectNoteReaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectNoteReaction>
 */
class ProjectNoteReactionFactory extends Factory
{
    protected $model = ProjectNoteReaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_note_id' => ProjectNote::factory(),
            'user_id' => User::factory(),
            'emoji' => fake()->randomElement(ReactionEmoji::cases()),
        ];
    }
}
