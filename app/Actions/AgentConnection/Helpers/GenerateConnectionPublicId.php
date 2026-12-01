<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiConnection;

class GenerateConnectionPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a connection.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(length: self::LENGTH, modelClass: AiConnection::class, withoutGlobalScope: 'stack');
    }
}
