<?php

namespace Database\Factories;

use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailStatus;
use App\Models\AiRoutine;
use App\Models\AiRoutineEmail;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AiRoutineEmail>
 */
class AiRoutineEmailFactory extends Factory
{
    /**
     * Define the model's default state: a queued email with a routine's answer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => Str::random(10),
            'routine_id' => AiRoutine::factory(),
            'stack_id' => fn (array $attributes) => AiRoutine::query()->withoutGlobalScope('stack')->withTrashed()->whereKey($attributes['routine_id'])->value('stack_id'),
            'run_id' => null,
            'approval_id' => null,
            'source' => RoutineEmailSource::Delivery,
            'to' => [fake()->safeEmail()],
            'subject' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'status' => RoutineEmailStatus::Queued,
        ];
    }
}
