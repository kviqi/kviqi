<?php

namespace App\Actions\Skill\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\Skill;

class GenerateSkillPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a skill.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(length: self::LENGTH, modelClass: Skill::class, withoutGlobalScope: 'stack');
    }
}
