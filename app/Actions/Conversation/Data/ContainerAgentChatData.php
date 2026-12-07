<?php

namespace App\Actions\Conversation\Data;

use App\Actions\Agent\Data\AgentData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent the viewer can chat with in a container's chat panel, with their chats with it there.
 */
#[TypeScript]
class ContainerAgentChatData extends Data
{
    /**
     * @param  string|null  $conversation_public_id  the viewer's latest chat with it in the container, its active chat; null when they have none
     * @param  int  $unread_count  unread messages in all the viewer's chats with it in the container
     * @param  bool  $is_working  whether it is answering in one of those chats right now
     * @param  string|null  $last_activity_at  when the active chat last changed (ISO 8601), so the panel can open on the agent of the latest chat; null when there is none
     */
    public function __construct(
        public readonly AgentData $agent,
        public readonly ?string $conversation_public_id,
        public readonly int $unread_count,
        public readonly bool $is_working,
        public readonly ?string $last_activity_at,
    ) {}
}
