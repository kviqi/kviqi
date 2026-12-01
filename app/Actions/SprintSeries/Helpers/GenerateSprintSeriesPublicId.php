<?php

namespace App\Actions\SprintSeries\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\SprintSeries;

class GenerateSprintSeriesPublicId
{
    public const int LENGTH = 8;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 8-character public id for a sprint series.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: SprintSeries::class,
            withTrashed: false,
            withoutGlobalScope: 'stack',
        );
    }
}
