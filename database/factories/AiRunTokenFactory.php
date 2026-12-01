<?php

namespace Database\Factories;

use App\Enums\GatewayTool;
use App\Models\AiRunAttempt;
use App\Models\AiRunToken;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AiRunToken>
 */
class AiRunTokenFactory extends Factory
{
    /**
     * Define the model's default state: a live token with every tool granted.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attempt_id' => AiRunAttempt::factory(),
            'token_hash' => AiRunToken::hash(Str::random(64)),
            'tools' => GatewayTool::values(GatewayTool::cases()),
            'expires_at' => now()->addMinutes(AiRunToken::LIFETIME_MINUTES),
        ];
    }

    /**
     * A token whose plain value is known, so a test can send it.
     */
    public function withToken(string $token): static
    {
        return $this->state(fn (array $attributes) => [
            'token_hash' => AiRunToken::hash($token),
        ]);
    }

    /**
     * A token for this attempt.
     */
    public function forAttempt(AiRunAttempt $attempt): static
    {
        return $this->state(fn (array $attributes) => [
            'attempt_id' => $attempt->id,
        ]);
    }

    /**
     * A token that grants only these tools.
     *
     * @param  list<GatewayTool>  $tools
     */
    public function withTools(array $tools): static
    {
        return $this->state(fn (array $attributes) => [
            'tools' => GatewayTool::values($tools),
        ]);
    }

    /**
     * A token whose lifetime ran out.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
