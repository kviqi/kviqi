<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StatusSummaryData extends Data
{
    public function __construct(
        public readonly string $status_key,
        public readonly int $sprint_points_total,
        public readonly int $time_estimate_minutes_total,
        public readonly int $time_estimate_days_total,
        public readonly int $time_estimate_hours_total,
        public readonly string $time_estimate_label,
    ) {}
}
