<?php

namespace App\Actions\SprintSeries\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class UpdateSprintSeriesData extends Data
{
    /**
     * Leave out the sprint length or the status set to keep it as it is.
     */
    public function __construct(
        public readonly string $name,
        public readonly int|Optional $length_days = new Optional,
        public readonly string|Optional $status_set_key = new Optional,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'length_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'status_set_key' => ['sometimes', 'string', 'max:64'],
        ];
    }
}
