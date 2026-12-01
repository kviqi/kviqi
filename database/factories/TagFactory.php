<?php

namespace Database\Factories;

use App\Enums\TagColor;
use App\Models\Container;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Tag> */
class TagFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'public_id' => Str::upper(Str::random(10)),
            'container_id' => Container::factory(),
            'stack_id' => fn (array $attributes): int => Container::findOrFail($attributes['container_id'])->stack_id,
            'scope_key' => fn (array $attributes): string => $attributes['container_id'] === null ? 'global' : 'container:'.$attributes['container_id'],
            'name' => $name,
            'normalized_name' => mb_strtolower($name),
            'color' => TagColor::Gray,
        ];
    }
}
