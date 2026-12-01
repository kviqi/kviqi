<?php

namespace App\Actions\Repository\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiRepository;

class GenerateRepositoryPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a repository, across all stacks.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiRepository::class,
            withoutGlobalScope: 'stack',
        );
    }
}
