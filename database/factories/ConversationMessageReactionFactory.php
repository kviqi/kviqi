<?php

namespace Database\Factories;

use App\Models\ConversationMessage;
use App\Models\ConversationMessageReaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConversationMessageReaction>
 */
class ConversationMessageReactionFactory extends Factory
{
    protected $model = ConversationMessageReaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message_id' => ConversationMessage::factory(),
            'user_id' => User::factory(),
            'emoji' => fake()->randomElement(['👍', '❤️', '😂', '🎉', '👀', '✅']),
        ];
    }
}
