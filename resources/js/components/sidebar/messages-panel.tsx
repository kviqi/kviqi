import { usePage } from '@inertiajs/react';
import { ConversationList } from '@/components/inbox/conversation-list';
import type { TChatAgentData } from '@/lib/chat-agents';
import type { TConversationData } from '@/lib/conversation-helpers';

type TMessagesPageProps = {
    conversations?: TConversationData[];
    conversation?: TConversationData;
    chat_agents?: TChatAgentData[];
};

/**
 * Chat: your agents, channels, chats and direct conversations, read from the
 * inbox page's props, with the open one highlighted.
 */
export function MessagesPanel() {
    const {
        conversations = [],
        conversation,
        chat_agents: chatAgents = [],
    } = usePage<TMessagesPageProps>().props;

    return (
        <div className="flex min-h-0 flex-1 flex-col">
            <ConversationList
                conversations={conversations}
                chatAgents={chatAgents}
                activePublicId={conversation?.public_id}
            />
        </div>
    );
}
