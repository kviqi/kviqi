import type { ReactNode } from 'react';
import { ConversationList } from '@/components/inbox/conversation-list';
import type { TChatAgentData } from '@/lib/chat-agents';
import type { TConversationData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

export interface IMessagesLayoutProps {
    conversations: TConversationData[];
    chatAgents: TChatAgentData[];
    /** The open conversation; on phones the list then gives way to it. */
    activePublicId?: string;
    children: ReactNode;
}

/**
 * Messages: the open conversation. The conversation list lives in the
 * section panel; on phones, and when the panel is collapsed to the rail,
 * the page shows it instead (on phones only one of the two at a time). Its
 * page sets the `fullHeight` layout prop, so it fills the screen below the
 * header.
 */
export function MessagesLayout({
    conversations,
    chatAgents,
    activePublicId,
    children,
}: IMessagesLayoutProps) {
    const hasOpenConversation = activePublicId !== undefined;

    return (
        <div className="grid min-h-0 flex-1 bg-background panel-hidden:md:grid-cols-[17rem_minmax(0,1fr)]">
            <aside
                className={cn(
                    'min-h-0 panel-shown:hidden',
                    hasOpenConversation && 'max-md:hidden',
                )}
            >
                <ConversationList
                    conversations={conversations}
                    chatAgents={chatAgents}
                    activePublicId={activePublicId}
                />
            </aside>
            <div
                className={cn(
                    'flex min-h-0 min-w-0',
                    !hasOpenConversation && 'max-md:hidden',
                )}
            >
                {children}
            </div>
        </div>
    );
}
