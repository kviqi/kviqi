<?php

namespace App\Actions\Task\Data;

use App\Enums\PromoteBacklogTarget;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class PromoteBacklogTaskData extends Data
{
    public function __construct(
        public readonly PromoteBacklogTarget $target,
        public readonly bool $confirm_create_upcoming = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'target' => ['bail', 'required', 'in:current,upcoming'],
            'confirm_create_upcoming' => ['sometimes', 'boolean'],
        ];
    }
}
