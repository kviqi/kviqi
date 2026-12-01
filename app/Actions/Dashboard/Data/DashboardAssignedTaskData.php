<?php

namespace App\Actions\Dashboard\Data;

use App\Enums\StatusType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class DashboardAssignedTaskData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $title,
        public readonly string $container_public_id,
        public readonly string $container_name,
        public readonly string $status_name,
        public readonly string $status_color,
        public readonly StatusType $status_type,
        public readonly ?string $due_date,
        public readonly ?int $time_estimate_minutes,
    ) {}
}
