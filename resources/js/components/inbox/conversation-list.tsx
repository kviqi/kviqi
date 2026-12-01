import { useMemo, useState } from 'react';
import { ChatAgentListSection } from '@/components/inbox/chat-agent-list-section';
import { ConversationListSection } from '@/components/inbox/conversation-list-section';
import { MessagesDialogs } from '@/components/inbox/messages-dialogs';
import type { TMessagesDialog } from '@/components/inbox/messages-dialogs';
import { MessagesNewMenu } from '@/components/inbox/messages-new-menu';
import { SidebarPanelHeader } from '@/components/sidebar/sidebar-panel-header';
import { SidebarPanelSearch } from '@/components/sidebar/sidebar-panel-search';
import { directConversationsByAgent } from '@/lib/chat-agents';
import type { TChatAgentData } from '@/lib/chat-agents';
import {
    conversationTitle,
    groupConversations,
} from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IConversationListProps {
    conversations: TConversationData[];
    /** Every agent you can chat with, for the Agents group. */
    chatAgents: TChatAgentData[];
    activePublicId?: string;
}

function matches(name: string, query: string): boolean {
    const needle = query.trim().toLowerCase();

    return needle === '' || name.toLowerCase().includes(needle);
}

/**
 * The navy Chat list: the "New" menu, a filter, then your agents first, your
 * channels, group chats, and direct messages with people, each group with its
 * own "+". It sits in the section panel, or in the page on phones and when
 * the panel is collapsed.
 */
export function ConversationList({
    conversations,
    chatAgents,
    activePublicId,
}: IConversationListProps) {
    const [query, setQuery] = useState('');
    const [dialog, setDialog] = useState<TMessagesDialog | null>(null);
    const isFiltering = query.trim() !== '';
    const conversationsByAgent = useMemo(
        () => directConversationsByAgent(conversations),
        [conversations],
    );
    const listedAgentConversations = new Set(
        chatAgents.map(
            (chatAgent) =>
                conversationsByAgent.get(chatAgent.agent.public_id)?.public_id,
        ),
    );
    const { channels, chats, direct } = groupConversations(
        conversations.filter((conversation) =>
            matches(conversationTitle(conversation), query),
        ),
    );
    const emptyText = (filtered: string, empty: string): string =>
        isFiltering ? `No ${filtered} match.` : empty;

    return (
        <div className="flex h-full min-h-0 flex-col bg-sidebar text-sidebar-foreground">
            <SidebarPanelHeader
                title="Chat"
                description="Your agents, channels, group chats and direct messages."
                action={<MessagesNewMenu onOpen={setDialog} />}
            />
            <SidebarPanelSearch
                value={query}
                onChange={setQuery}
                label="Find an agent or conversation"
            />
            <nav
                aria-label="Conversations"
                className="flex-1 space-y-4 overflow-y-auto px-2.5 pt-1 pb-4"
            >
                <ChatAgentListSection
                    chatAgents={chatAgents.filter((chatAgent) =>
                        matches(chatAgent.agent.name, query),
                    )}
                    conversationsByAgent={conversationsByAgent}
                    activePublicId={activePublicId}
                    emptyText={emptyText(
                        'agents',
                        'No agents to chat with yet. Make one with +.',
                    )}
                />
                <ConversationListSection
                    title="Channels"
                    action={{
                        label: 'Browse channels',
                        onClick: () => setDialog('browse'),
                    }}
                    conversations={channels}
                    activePublicId={activePublicId}
                    emptyText={emptyText(
                        'channels',
                        'No channels yet. Browse them or make one with +.',
                    )}
                />
                <ConversationListSection
                    title="Group chats"
                    action={{
                        label: 'New group chat',
                        onClick: () => setDialog('chat'),
                    }}
                    conversations={chats}
                    activePublicId={activePublicId}
                    emptyText={emptyText(
                        'group chats',
                        'No group chats yet. Start one with +.',
                    )}
                />
                <ConversationListSection
                    title="Direct messages"
                    action={{
                        label: 'New message',
                        onClick: () => setDialog('direct'),
                    }}
                    conversations={direct.filter(
                        (conversation) =>
                            !listedAgentConversations.has(
                                conversation.public_id,
                            ),
                    )}
                    activePublicId={activePublicId}
                    emptyText={emptyText(
                        'direct messages',
                        'Message someone in your workspace with +.',
                    )}
                />
            </nav>
            <MessagesDialogs
                dialog={dialog}
                onOpen={setDialog}
                onClose={() => setDialog(null)}
            />
        </div>
    );
}
