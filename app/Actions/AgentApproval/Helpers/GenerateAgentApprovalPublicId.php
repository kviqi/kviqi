<?php

namespace App\Actions\AgentApproval\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiApproval;

class GenerateAgentApprovalPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for an agent approval.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: AiApproval::class,
        );
    }
}
