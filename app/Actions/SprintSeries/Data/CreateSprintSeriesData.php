<?php

namespace App\Actions\SprintSeries\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class CreateSprintSeriesData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $status_set_key,
        public readonly string $start_date,
        public readonly ?int $length_days,
        public readonly ?string $first_sprint_name,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'status_set_key' => ['bail', 'required', 'string', 'max:64'],
            'start_date' => ['bail', 'required', 'date'],
            'length_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'first_sprint_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
