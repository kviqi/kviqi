<?php

namespace Database\Factories;

use App\Enums\AiProvider;
use App\Models\Stack;
use App\Models\StackAiSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StackAiSetting>
 */
class StackAiSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stack_id' => Stack::factory(),
            'enabled' => false,
            'provider' => AiProvider::Gemini,
            'model' => 'gemini-3.6-flash',
            'api_key' => null,
        ];
    }

    public function enabled(): static
    {
        return $this->state([
            'enabled' => true,
            'api_key' => 'test-gemini-key',
        ]);
    }
}
