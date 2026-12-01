<?php

namespace App\Actions\ProjectFile\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\ProjectFile;

class GenerateProjectFilePublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a project file.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: ProjectFile::class,
            withTrashed: true,
        );
    }
}
