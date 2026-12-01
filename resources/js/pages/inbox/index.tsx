import { Head, setLayoutProps } from '@inertiajs/react';
import { MessagesSquare } from 'lucide-react';
import { MessagesLayout } from '@/components/inbox/messages-layout';
import type { TChatAgentData } from '@/lib/chat-agents';
import type { TConversationData } from '@/lib/conversation-helpers';
import { index as inboxIndex } from '@/routes/inbox';

interface IInboxIndexPageProps {
    conversations: TConversationData[];
    chat_agents: TChatAgentData[];
}

export default function InboxIndexPage({
    conversations,
    chat_agents: chatAgents,
}: IInboxIndexPageProps) {
    setLayoutProps({
        fullHeight: true,
        breadcrumbs: [{ title: 'Chat', href: inboxIndex() }],
    });

    return (
        <>
            <Head title="Chat" />
            <MessagesLayout
                conversations={conversations}
                chatAgents={chatAgents}
            >
                <div className="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center">
                    <MessagesSquare
                        className="size-8 text-muted-foreground"
                        aria-hidden
                    />
                    <p className="max-w-sm text-sm text-muted-foreground">
                        Pick an agent to talk to, or a channel or group chat.
                        New starts a channel, a group chat or a message to
                        someone.
                    </p>
                </div>
            </MessagesLayout>
        </>
    );
}
