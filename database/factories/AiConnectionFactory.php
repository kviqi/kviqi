<?php

namespace Database\Factories;

use App\Models\AiConnection;
use App\Models\Stack;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AiConnection>
 */
class AiConnectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::lower(Str::random(8));

        return [
            'public_id' => Str::random(10),
            'stack_id' => Stack::factory(),
            'name' => Str::ucfirst($slug),
            'slug' => $slug,
            'url' => "https://{$slug}.example.com/mcp",
            'token' => 'secret-'.Str::random(24),
        ];
    }
}
