<?php

namespace App\Actions\Bookmark\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\Bookmark;

class GenerateBookmarkPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a bookmark.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: Bookmark::class,
            withoutGlobalScope: 'stack',
        );
    }
}
