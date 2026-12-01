import { Head, setLayoutProps } from '@inertiajs/react';
import { ConversationThread } from '@/components/inbox/conversation-thread';
import { MessagesLayout } from '@/components/inbox/messages-layout';
import { chatAgentOf } from '@/lib/chat-agents';
import type { TChatAgentData } from '@/lib/chat-agents';
import { conversationTitle } from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TConversationMessageData,
} from '@/lib/conversation-helpers';
import { index as inboxIndex, show as showConversation } from '@/routes/inbox';

interface IInboxShowPageProps {
    conversations?: TConversationData[];
    chat_agents?: TChatAgentData[];
    conversation: TConversationData;
    messages: TConversationMessageData[];
}

export default function InboxShowPage({
    conversations = [],
    chat_agents: chatAgents = [],
    conversation,
    messages,
}: IInboxShowPageProps) {
    const title = conversationTitle(conversation);

    setLayoutProps({
        fullHeight: true,
        breadcrumbs: [
            { title: 'Chat', href: inboxIndex() },
            { title, href: showConversation(conversation.public_id) },
        ],
    });

    return (
        <>
            <Head title={`${title} · Chat`} />
            <MessagesLayout
                conversations={conversations}
                chatAgents={chatAgents}
                activePublicId={conversation.public_id}
            >
                <ConversationThread
                    conversation={conversation}
                    messages={messages}
                    chatAgent={chatAgentOf(chatAgents, conversation)}
                />
            </MessagesLayout>
        </>
    );
}
