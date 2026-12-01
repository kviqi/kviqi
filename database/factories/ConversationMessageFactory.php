<?php

namespace Database\Factories;

use App\Actions\Conversation\Helpers\GenerateConversationMessagePublicId;
use App\Enums\ConversationMessageKind;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConversationMessage>
 */
class ConversationMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateConversationMessagePublicId::class)->handle(),
            'conversation_id' => Conversation::factory(),
            'user_id' => User::factory(),
            'task_id' => null,
            'run_id' => null,
            'kind' => ConversationMessageKind::Message,
            'body' => fake()->sentence(),
        ];
    }

    /**
     * A message from this participant in this conversation.
     */
    public function from(User $author, Conversation $conversation): static
    {
        return $this->state(fn (): array => [
            'conversation_id' => $conversation->id,
            'user_id' => $author->id,
        ]);
    }

    /**
     * A message that asks for an answer.
     */
    public function question(): static
    {
        return $this->state(fn (): array => ['kind' => ConversationMessageKind::Question]);
    }
}
