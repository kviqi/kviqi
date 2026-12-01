<?php

namespace App\Actions\PersonalityPreset\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\PersonalityPreset;

class GeneratePersonalityPresetPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a personality preset.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(length: self::LENGTH, modelClass: PersonalityPreset::class, withoutGlobalScope: 'stack');
    }
}
