<?php

namespace App\Actions\ContainerBrief\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\ContainerBrief;

class GenerateContainerBriefPublicId
{
    public const int LENGTH = 12;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique public id for a container brief.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: ContainerBrief::class,
        );
    }
}
