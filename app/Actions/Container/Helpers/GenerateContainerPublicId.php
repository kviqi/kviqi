<?php

namespace App\Actions\Container\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\Container;

class GenerateContainerPublicId
{
    public const int LENGTH = 8;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 8-character public id for a container.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: Container::class,
            withTrashed: true,
            withoutGlobalScope: 'stack',
        );
    }
}
