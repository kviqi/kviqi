<?php

namespace App\Actions\AgentRun\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiRun;

class GenerateAgentRunPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for an agent run.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiRun::class,
        );
    }
}
