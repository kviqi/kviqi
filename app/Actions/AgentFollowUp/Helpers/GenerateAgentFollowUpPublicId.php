<?php

namespace App\Actions\AgentFollowUp\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiFollowUp;

class GenerateAgentFollowUpPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for an agent follow-up.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiFollowUp::class,
            withoutGlobalScope: 'stack',
        );
    }
}
