<?php

namespace App\Actions\Standup\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\StandupNote;

class GenerateStandupNotePublicId
{
    public const int LENGTH = 12;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique public id for a standup note.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: StandupNote::class,
        );
    }
}
