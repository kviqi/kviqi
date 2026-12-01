import { ConversationListItem } from '@/components/inbox/conversation-list-item';
import type { ISidebarPanelGroupAction } from '@/components/sidebar/sidebar-panel-group';
import { SidebarPanelGroup } from '@/components/sidebar/sidebar-panel-group';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IConversationListSectionProps {
    title: string;
    action: ISidebarPanelGroupAction;
    conversations: TConversationData[];
    activePublicId?: string;
    /** Said when the group is empty; "No … match." while filtering. */
    emptyText: string;
}

/** One group in the Messages list: Channels, Chats or Direct messages. */
export function ConversationListSection({
    title,
    action,
    conversations,
    activePublicId,
    emptyText,
}: IConversationListSectionProps) {
    return (
        <SidebarPanelGroup
            title={title}
            action={action}
            emptyText={conversations.length > 0 ? null : emptyText}
        >
            {conversations.map((conversation) => (
                <ConversationListItem
                    key={conversation.public_id}
                    conversation={conversation}
                    isActive={conversation.public_id === activePublicId}
                />
            ))}
        </SidebarPanelGroup>
    );
}
