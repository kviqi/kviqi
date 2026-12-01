import { Link } from '@inertiajs/react';
import { BellOff } from 'lucide-react';
import { BookmarkMenuItem } from '@/components/sidebar/bookmark-menu-item';
import { sidebarPanelItemClass } from '@/components/sidebar/sidebar-panel-link';
import { SidebarPanelMenuItem } from '@/components/sidebar/sidebar-panel-menu-item';
import { SidebarUnreadBadge } from '@/components/sidebar/sidebar-unread-badge';
import { UserAvatar } from '@/components/user-avatar';
import { chatAgentStatus } from '@/lib/chat-agents';
import type { TChatAgentData, TChatAgentTone } from '@/lib/chat-agents';
import type { TConversationData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';
import { show as showConversation } from '@/routes/inbox';
import { store as storeDirect } from '@/routes/inbox/direct';

export interface IChatAgentListItemProps {
    chatAgent: TChatAgentData;
    /** Your direct conversation with it, once it has messages. */
    conversation: TConversationData | null;
    isActive: boolean;
}

const TONE_CLASS: Record<TChatAgentTone, string> = {
    default: 'text-sidebar-muted',
    working: 'text-messages-working',
    'needs-you': 'text-warning',
};

/**
 * One agent in the Chat sidebar: its picture with a teal dot while it works,
 * its name, and a line on what it does or whether it waits on you. It opens
 * your direct conversation with it, starting one the first time.
 */
export function ChatAgentListItem({
    chatAgent,
    conversation,
    isActive,
}: IChatAgentListItemProps) {
    const { agent } = chatAgent;
    const status = chatAgentStatus(chatAgent, conversation);
    const unreadCount = conversation?.unread_count ?? 0;
    const conversationPublicId =
        conversation?.public_id ?? chatAgent.conversation_public_id;
    const linkProps =
        conversationPublicId === null
            ? {
                  href: storeDirect(),
                  method: 'post' as const,
                  data: { agent_public_id: agent.public_id },
                  as: 'button' as const,
              }
            : {
                  href: showConversation(conversationPublicId),
                  preserveScroll: true,
                  'aria-current': isActive ? ('page' as const) : undefined,
              };
    const link = (
        <Link
            {...linkProps}
            className={cn(
                sidebarPanelItemClass(isActive, conversationPublicId !== null),
                'min-h-12 md:min-h-11',
                !isActive && unreadCount > 0 && 'font-bold text-sidebar-strong',
                !isActive && status.isOff && 'opacity-60',
            )}
        >
            <span className="relative flex shrink-0">
                <UserAvatar
                    user={agent}
                    variant="tile"
                    className="size-[30px] rounded-[7px] text-[15px]"
                />
                {status.tone === 'working' ? (
                    <span
                        aria-hidden
                        className="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full bg-messages-working ring-2 ring-sidebar"
                    />
                ) : null}
            </span>
            <span className="flex min-w-0 flex-1 flex-col leading-tight">
                <span className="truncate">{agent.name}</span>
                <span
                    className={cn(
                        'truncate text-xs font-normal',
                        isActive
                            ? 'text-sidebar-primary-foreground/85'
                            : TONE_CLASS[status.tone],
                    )}
                >
                    {status.text}
                </span>
            </span>
            {conversation?.notifications === 'muted' ? (
                <BellOff
                    className="size-3.5 shrink-0 opacity-60"
                    aria-label="Muted"
                />
            ) : null}
            {unreadCount > 0 ? (
                <SidebarUnreadBadge count={unreadCount} />
            ) : null}
        </Link>
    );

    if (conversationPublicId === null) {
        return <li>{link}</li>;
    }

    return (
        <SidebarPanelMenuItem
            name={agent.name}
            menuItems={
                <BookmarkMenuItem
                    kind="conversation"
                    targetPublicId={conversationPublicId}
                />
            }
        >
            {link}
        </SidebarPanelMenuItem>
    );
}
