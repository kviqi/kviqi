<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiRoutine;

class GenerateRoutinePublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a routine.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiRoutine::class,
            withTrashed: true,
            withoutGlobalScope: 'stack',
        );
    }
}
