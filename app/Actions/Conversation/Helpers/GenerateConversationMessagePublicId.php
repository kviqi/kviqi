<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\ConversationMessage;

class GenerateConversationMessagePublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a conversation message.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: ConversationMessage::class,
        );
    }
}
