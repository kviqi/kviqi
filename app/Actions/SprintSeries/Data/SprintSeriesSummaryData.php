<?php

namespace App\Actions\SprintSeries\Data;

use App\Models\SprintSeries;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SprintSeriesSummaryData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
    ) {}

    public static function fromModel(SprintSeries $series): self
    {
        return new self(
            public_id: $series->public_id,
            name: $series->name,
        );
    }
}
