<?php

namespace App\Actions\AgentRun\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiRunAttempt;

class GenerateAgentRunAttemptPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for an agent run attempt.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiRunAttempt::class,
        );
    }
}
