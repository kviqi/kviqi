<?php

namespace Database\Factories;

use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Status>
 */
class StatusFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status_set_id' => StatusSet::factory(),
            'key' => null,
            'name' => fake()->word().'_'.uniqid(),
            'color' => null,
            'sort_order' => fake()->numberBetween(0, 10),
            'type' => StatusType::Active,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Status $status): void {
            if ($status->key !== null) {
                return;
            }

            $status->key = app(GenerateStackKey::class)->fromNameInScope(
                name: $status->name,
                scopeColumn: 'status_set_id',
                scopeId: $status->status_set_id,
                modelClass: Status::class,
            );
        });
    }

    /** State: open type. */
    public function open(): static
    {
        return $this->state(['type' => StatusType::Open]);
    }

    /** State: active type (default). */
    public function active(): static
    {
        return $this->state(['type' => StatusType::Active]);
    }

    /** State: done type. */
    public function done(): static
    {
        return $this->state(['type' => StatusType::Done]);
    }

    /** State: closed type. Visible on the board, excluded from workload totals. */
    public function closed(): static
    {
        return $this->state(['type' => StatusType::Closed]);
    }

    /** State: with a hex color. */
    public function withColor(): static
    {
        return $this->state([
            'color' => fake()->hexColor(),
        ]);
    }
}
