<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class MoveTaskToContainerData extends Data
{
    public function __construct(
        public readonly string $container_public_id,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['bail', 'required', 'string', 'size:8', 'exists:containers,public_id'],
        ];
    }
}
