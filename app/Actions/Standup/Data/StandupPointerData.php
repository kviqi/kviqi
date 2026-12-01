<?php

namespace App\Actions\Standup\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StandupPointerData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $detail,
    ) {}
}
