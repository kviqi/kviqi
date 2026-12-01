<?php

namespace App\Actions\ForYou\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project the person has open todos in, and how many.
 */
#[TypeScript]
class ForYouProjectCountData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly int $count,
    ) {}
}
