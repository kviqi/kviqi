<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\ConversationIntegration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ConversationIntegration>
 */
class ConversationIntegrationFactory extends Factory
{
    /**
     * Define the model's default state. The key is random and not kept: use `withKey()` to
     * post with it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = ConversationIntegration::newKey();

        return [
            'public_id' => Str::random(10),
            'conversation_id' => Conversation::factory()->channel(),
            'user_id' => fn (array $attributes) => User::factory()->integration()->create([
                'name' => fake()->words(2, true),
                'stack_id' => Conversation::query()->withoutGlobalScope('stack')->whereKey($attributes['conversation_id'])->value('stack_id'),
            ]),
            'created_by' => null,
            'token_hash' => ConversationIntegration::hash($key),
            'token_prefix' => ConversationIntegration::shownPrefix($key),
            'last_used_at' => null,
        ];
    }

    /**
     * A tool whose key is the one given, so a test can post with it.
     */
    public function withKey(string $key): static
    {
        return $this->state(fn (): array => [
            'token_hash' => ConversationIntegration::hash($key),
            'token_prefix' => ConversationIntegration::shownPrefix($key),
        ]);
    }
}
