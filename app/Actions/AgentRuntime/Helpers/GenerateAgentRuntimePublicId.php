<?php

namespace App\Actions\AgentRuntime\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiRuntime;

class GenerateAgentRuntimePublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a runtime.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiRuntime::class,
        );
    }
}
