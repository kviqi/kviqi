<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One conversation and its latest messages, oldest first.
 */
#[TypeScript]
class ConversationThreadData extends Data
{
    /**
     * @param  array<int, ConversationMessageData>  $messages
     */
    public function __construct(
        public readonly ConversationData $conversation,
        #[DataCollectionOf(ConversationMessageData::class)]
        public readonly array $messages,
    ) {}
}
