<?php

namespace App\Actions\Conversation\Data;

use App\Models\ConversationIntegration;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tool connected to a channel, as its details panel lists it. Never holds the key.
 */
#[TypeScript]
class ChannelToolData extends Data
{
    /**
     * @param  string  $token_prefix  the key's first characters, to tell keys apart
     * @param  string|null  $created_by_name  who connected it, null once they are gone
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ?string $avatar_emoji,
        public readonly string $token_prefix,
        public readonly ?string $last_used_at,
        public readonly ?string $created_by_name,
        public readonly string $created_at,
    ) {}

    /**
     * @param  ConversationIntegration  $tool  with its `user` and `creator` loaded; the tool's name and
     *                                         picture are its user's
     */
    public static function fromModel(ConversationIntegration $tool): self
    {
        return new self(
            public_id: $tool->public_id,
            name: (string) $tool->user?->name,
            avatar_emoji: $tool->user?->avatar_emoji,
            token_prefix: $tool->token_prefix,
            last_used_at: $tool->last_used_at?->toIso8601String(),
            created_by_name: $tool->creator?->name,
            created_at: $tool->created_at->toIso8601String(),
        );
    }
}
