<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One emoji's reactions to a message, as a pill under it.
 */
#[TypeScript]
class ConversationMessageReactionData extends Data
{
    /**
     * @param  bool  $reacted_by_viewer  whether the viewer is one of them, so their pill is tinted
     * @param  list<string>  $names  who reacted, first first, at most `BuildConversationData::REACTION_NAMES_LIMIT`
     */
    public function __construct(
        public readonly string $emoji,
        public readonly int $count,
        public readonly bool $reacted_by_viewer,
        public readonly array $names,
    ) {}
}
