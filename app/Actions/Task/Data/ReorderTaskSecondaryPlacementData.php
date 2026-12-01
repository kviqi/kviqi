<?php

namespace App\Actions\Task\Data;

use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * Move a task's secondary placement on that container's board. Send `after_public_id`
 * (the row just above the drop, null for the top) to place it after that row;
 * `position` is the index among the placements and is ignored when `after_public_id` is sent.
 */
class ReorderTaskSecondaryPlacementData extends Data
{
    public function __construct(
        public readonly ?int $position,
        public readonly ?string $status_key,
        public readonly string|Optional|null $after_public_id = new Optional,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'position' => [
                Rule::requiredIf(fn (): bool => ! array_key_exists('after_public_id', $context->payload ?? [])),
                'nullable',
                'integer',
                'min:0',
            ],
            'status_key' => ['nullable', 'string', 'max:64'],
            'after_public_id' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
