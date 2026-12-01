<?php

namespace App\Actions\Routine\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Turn routines on or off for the stack.
 */
#[TypeScript]
class SetRoutinesEnabledData extends Data
{
    public function __construct(
        public readonly bool $enabled,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }
}
