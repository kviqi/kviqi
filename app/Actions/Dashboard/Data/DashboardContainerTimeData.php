<?php

namespace App\Actions\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class DashboardContainerTimeData extends Data
{
    public function __construct(
        public readonly string $container_public_id,
        public readonly string $container_name,
        public readonly int $total_minutes,
        public readonly float $share_percent,
    ) {}
}
