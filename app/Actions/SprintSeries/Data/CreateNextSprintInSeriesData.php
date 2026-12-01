<?php

namespace App\Actions\SprintSeries\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class CreateNextSprintInSeriesData extends Data
{
    public function __construct(
        public readonly ?string $name,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
