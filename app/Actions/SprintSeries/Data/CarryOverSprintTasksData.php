<?php

namespace App\Actions\SprintSeries\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class CarryOverSprintTasksData extends Data
{
    public function __construct(
        public readonly string $source_sprint_public_id,
        public readonly string $target_sprint_public_id,
        public readonly ?bool $include_done,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'source_sprint_public_id' => ['bail', 'required', 'string', 'size:8'],
            'target_sprint_public_id' => ['bail', 'required', 'string', 'size:8'],
            'include_done' => ['nullable', 'boolean'],
        ];
    }
}
