<?php

namespace App\Actions\Routine\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project, list or sprint a routine covers.
 */
#[TypeScript]
class RoutineScopeData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
    ) {}
}
