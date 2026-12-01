<?php

namespace Database\Factories;

use App\Actions\SprintSeries\Helpers\GenerateSprintSeriesPublicId;
use App\Models\SprintSeries;
use App\Models\Stack;
use App\Models\StatusSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SprintSeries>
 */
class SprintSeriesFactory extends Factory
{
    protected $model = SprintSeries::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true).' Series',
            'length_days' => 14,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (SprintSeries $series): void {
            if ($series->stack_id === null) {
                $series->stack_id = Stack::factory()->create()->id;
            }

            if ($series->status_set_id === null) {
                $series->status_set_id = StatusSet::factory()->create([
                    'stack_id' => $series->stack_id,
                ])->id;
            }

            if ($series->public_id === null) {
                $series->public_id = app(GenerateSprintSeriesPublicId::class)->handle();
            }
        });
    }
}
