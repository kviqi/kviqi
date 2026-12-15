<?php

namespace App\Actions\Activity\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * When a For you row comes back to the inbox. None brings it back now.
 */
#[TypeScript]
class RemindActivityGroupData extends Data
{
    public function __construct(
        public readonly ?string $remind_at = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'remind_at' => ['present', 'nullable', 'date', 'after:now'],
        ];
    }
}
