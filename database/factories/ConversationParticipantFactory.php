<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConversationParticipant>
 */
class ConversationParticipantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'user_id' => fn (array $attributes) => User::factory()->create([
                'stack_id' => Conversation::query()->withoutGlobalScope('stack')->whereKey($attributes['conversation_id'])->value('stack_id'),
            ]),
            'last_read_message_id' => null,
        ];
    }
}
