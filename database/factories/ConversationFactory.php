<?php

namespace Database\Factories;

use App\Actions\Conversation\Helpers\GenerateConversationPublicId;
use App\Enums\ConversationKind;
use App\Enums\ConversationVisibility;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateConversationPublicId::class)->handle(),
            'stack_id' => Stack::factory(),
            'kind' => ConversationKind::Direct,
            'pair_key' => null,
        ];
    }

    /**
     * A direct conversation between two users of the same stack, such as a person and their agent.
     */
    public function between(User $first, User $second): static
    {
        return $this
            ->state(fn (): array => [
                'stack_id' => $first->stack_id,
                'pair_key' => Conversation::pairKey($first, $second),
            ])
            ->afterCreating(function (Conversation $conversation) use ($first, $second): void {
                foreach ([$first, $second] as $participant) {
                    ConversationParticipant::factory()->create([
                        'conversation_id' => $conversation->id,
                        'user_id' => $participant->id,
                    ]);
                }
            });
    }

    /**
     * A chat a person started, with them and the given users (such as one of their agents) in it.
     */
    public function chat(User $creator, User ...$others): static
    {
        return $this
            ->state(fn (): array => [
                'stack_id' => $creator->stack_id,
                'kind' => ConversationKind::Chat,
                'title' => fake()->sentence(4),
                'created_by' => $creator->id,
            ])
            ->afterCreating(function (Conversation $conversation) use ($creator, $others): void {
                foreach ([$creator, ...$others] as $participant) {
                    ConversationParticipant::factory()->create([
                        'conversation_id' => $conversation->id,
                        'user_id' => $participant->id,
                    ]);
                }
            });
    }

    /**
     * A channel, public unless said otherwise. With a creator, they and the given users are in it.
     */
    public function channel(?User $creator = null, User ...$others): static
    {
        return $this
            ->state(fn (): array => [
                ...($creator !== null ? ['stack_id' => $creator->stack_id] : []),
                'kind' => ConversationKind::Channel,
                'visibility' => ConversationVisibility::Public,
                'title' => 'channel-'.fake()->unique()->lexify('??????????'),
                'description' => null,
                'created_by' => $creator?->id,
            ])
            ->afterCreating(function (Conversation $conversation) use ($creator, $others): void {
                foreach ($creator !== null ? [$creator, ...$others] : [] as $participant) {
                    ConversationParticipant::factory()->create([
                        'conversation_id' => $conversation->id,
                        'user_id' => $participant->id,
                    ]);
                }
            });
    }

    /**
     * A private channel, invite only.
     */
    public function private(): static
    {
        return $this->state(fn (): array => [
            'visibility' => ConversationVisibility::Private,
        ]);
    }
}
