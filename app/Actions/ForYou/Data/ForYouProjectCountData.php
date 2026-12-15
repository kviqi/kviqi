<?php

namespace App\Actions\ForYou\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project with tasks in the person's For you inbox, and how many.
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
