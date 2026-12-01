<?php

namespace Database\Factories;

use App\Enums\RoutinePermission;
use App\Models\AiConnection;
use App\Models\AiConnectionTool;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiConnectionTool>
 */
class AiConnectionToolFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->lexify('tool_??????');

        return [
            'connection_id' => AiConnection::factory(),
            'name' => $name,
            'gateway_name' => fn (array $attributes): string => AiConnection::query()->withoutGlobalScope('stack')->whereKey($attributes['connection_id'])->value('slug').'__'.$attributes['name'],
            'description' => fake()->sentence(),
            'input_schema' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string']]],
            'is_read_only' => true,
            'mode' => RoutinePermission::DoIt,
        ];
    }

    /** A tool that changes something, which starts off. */
    public function writing(): static
    {
        return $this->state(['is_read_only' => false, 'mode' => RoutinePermission::Off]);
    }
}
