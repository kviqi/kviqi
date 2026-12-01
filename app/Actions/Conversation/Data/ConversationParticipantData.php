<?php

namespace App\Actions\Conversation\Data;

use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Someone taking part in a conversation. Expects the user's `agent` and its `owner` to be loaded.
 */
#[TypeScript]
class ConversationParticipantData extends Data
{
    /**
     * @param  string|null  $agent_public_id  the agent this participant acts for, null for a person
     * @param  string|null  $avatar_emoji  the agent's picture, null for a person or an agent without one
     * @param  string|null  $owner_name  the person an agent belongs to, null for a person
     * @param  bool  $is_viewers_agent  whether it is one of the viewer's own agents
     * @param  bool  $is_creator  whether this person started the chat or channel
     */
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly bool $is_agent,
        public readonly ?string $agent_public_id,
        public readonly ?string $avatar_emoji,
        public readonly ?string $owner_name,
        public readonly bool $is_viewers_agent,
        public readonly bool $is_shared_agent,
        public readonly bool $is_creator,
    ) {}

    public static function fromModel(User $user, User $viewer, ?int $creatorId = null): self
    {
        $agent = $user->isAgent() ? $user->agent : null;

        return new self(
            name: $user->name,
            email: $user->email,
            is_agent: $user->isAgent(),
            agent_public_id: $agent?->public_id,
            avatar_emoji: $user->avatar_emoji,
            owner_name: $agent?->owner?->name,
            is_viewers_agent: $agent !== null && (int) $agent->owner_user_id === (int) $viewer->id,
            is_shared_agent: $agent?->isShared() ?? false,
            is_creator: $creatorId !== null && (int) $user->id === $creatorId,
        );
    }
}
