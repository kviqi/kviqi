<?php

namespace App\Actions\Agent\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiAgent;

class GenerateAgentPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for an agent.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiAgent::class,
            withTrashed: true,
        );
    }
}
