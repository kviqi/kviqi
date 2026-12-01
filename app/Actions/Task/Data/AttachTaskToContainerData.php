<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class AttachTaskToContainerData extends Data
{
    public function __construct(
        public readonly string $container_public_id,
        public readonly ?string $status_key,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['bail', 'required', 'string', 'size:8', 'exists:containers,public_id'],
            'status_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
