<?php

namespace App\Actions\Stack\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\Stack;

class GenerateStackPublicId
{
    public const int LENGTH = 6;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 6-character public id for a stack.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: Stack::class,
        );
    }
}
