<?php

namespace App\Actions\Task\Data;

use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * Move a subtask within its parent. Send `after_public_id` (the subtask just above
 * the drop, null for the top) or `position`; `position` is ignored when
 * `after_public_id` is sent.
 */
class ReorderSubtaskData extends Data
{
    public function __construct(
        public readonly ?int $position,
        public readonly string|Optional|null $after_public_id = new Optional,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'position' => [
                'bail',
                Rule::requiredIf(fn (): bool => ! array_key_exists('after_public_id', $context->payload ?? [])),
                'nullable',
                'integer',
                'min:0',
            ],
            'after_public_id' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
