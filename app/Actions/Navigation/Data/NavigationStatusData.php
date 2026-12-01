<?php

namespace App\Actions\Navigation\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A status as the sidebar draws it in a status set's color strip.
 */
#[TypeScript]
class NavigationStatusData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly ?string $color,
    ) {}
}
