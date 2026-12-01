<?php

namespace App\Actions\ProjectNote\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\ProjectNote;

class GenerateProjectNotePublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a project note.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: ProjectNote::class,
            withTrashed: true,
        );
    }
}
