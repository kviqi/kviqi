<?php

namespace App\Actions\ContainerBrief\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ContainerBriefItemData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $detail,
    ) {}
}
