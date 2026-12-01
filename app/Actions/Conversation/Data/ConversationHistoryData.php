<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * One page of a conversation's messages, newest first, and whether older ones remain.
 */
class ConversationHistoryData extends Data
{
    /**
     * @param  array<int, ConversationHistoryMessageData>  $messages
     */
    public function __construct(
        #[DataCollectionOf(ConversationHistoryMessageData::class)]
        public readonly array $messages,
        public readonly bool $has_more,
    ) {}
}
