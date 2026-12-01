<?php

namespace App\Actions\SprintSeries\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CarryOverSprintTasksResultData extends Data
{
    public function __construct(
        public readonly string $job_id,
        public readonly string $queued_at,
    ) {}
}
