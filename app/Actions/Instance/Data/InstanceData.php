<?php

namespace App\Actions\Instance\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class InstanceData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly int $protocol_version,
        public readonly int $api_version,
        public readonly string $min_desktop_version,
    ) {}
}
