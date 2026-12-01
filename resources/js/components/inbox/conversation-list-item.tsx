import { Link } from '@inertiajs/react';
import { BellOff } from 'lucide-react';
import { AgentTag } from '@/components/inbox/agent-tag';
import { ApprovalBadge } from '@/components/inbox/approval-badge';
import { ParticipantPile } from '@/components/inbox/participant-pile';
import { QuestionBadge } from '@/components/inbox/question-badge';
import { BookmarkMenuItem } from '@/components/sidebar/bookmark-menu-item';
import {
    conversationIconKind,
    SidebarChatIcon,
} from '@/components/sidebar/sidebar-chat-icon';
import { sidebarPanelItemClass } from '@/components/sidebar/sidebar-panel-link';
import { SidebarPanelMenuItem } from '@/components/sidebar/sidebar-panel-menu-item';
import { SidebarUnreadBadge } from '@/components/sidebar/sidebar-unread-badge';
import { UserAvatar } from '@/components/user-avatar';
import {
    conversationAgent,
    conversationTitle,
    isPendingApproval,
} from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';
import { show as showConversation } from '@/routes/inbox';

export interface IConversationListItemProps {
    conversation: TConversationData;
    isActive?: boolean;
}

/** The outlined badges, readable on the dark list. */
const LIST_BADGE_CLASS =
    'h-5 border-sidebar-border px-1.5 text-[11px] text-sidebar-foreground';

/**
 * One channel (with a `#` or a lock), chat (with its icon) or direct
 * conversation (with a person's round avatar) in the dark list. Channels and
 * chats end with who is in them (`ParticipantPile`). Unread ones are bold with a red count, muted ones show a crossed-out
 * bell, and the open one is highlighted.
 * Its "…" menu (also on right-click) bookmarks it.
 */
export function ConversationListItem({
    conversation,
    isActive = false,
}: IConversationListItemProps) {
    const lastMessage = conversation.last_message;
    const unreadCount = conversation.unread_count;
    const isUnread = unreadCount > 0;
    const iconKind = conversationIconKind(conversation);
    const title = conversationTitle(conversation);
    const isWithAgent =
        iconKind === null &&
        conversation.participants.some((participant) => participant.is_agent);

    return (
        <SidebarPanelMenuItem
            name={title}
            menuItems={
                <BookmarkMenuItem
                    kind="conversation"
                    targetPublicId={conversation.public_id}
                />
            }
        >
            <Link
                href={showConversation(conversation.public_id)}
                preserveScroll
                aria-current={isActive ? 'page' : undefined}
                className={cn(
                    sidebarPanelItemClass(isActive, true),
                    !isActive && isUnread && 'font-bold text-sidebar-strong',
                )}
            >
                {iconKind !== null ? (
                    <SidebarChatIcon
                        kind={iconKind}
                        isActive={isActive}
                        className="w-6"
                    />
                ) : (
                    <UserAvatar
                        user={{
                            name: title,
                            avatar_emoji:
                                conversationAgent(conversation)?.avatar_emoji,
                        }}
                        variant="tile"
                        className={cn(
                            'size-6 text-[11px]',
                            isWithAgent ? 'rounded-md' : 'rounded-full',
                        )}
                    />
                )}
                <span className="min-w-0 flex-1 truncate">{title}</span>
                {iconKind !== null ? (
                    <ParticipantPile
                        conversation={conversation}
                        isActive={isActive}
                    />
                ) : null}
                {isWithAgent ? (
                    <AgentTag
                        variant="list"
                        className={cn(
                            isActive &&
                                'border-sidebar-primary-foreground/40 text-sidebar-primary-foreground',
                        )}
                    />
                ) : null}
                {lastMessage?.kind === 'question' ? (
                    <QuestionBadge className={LIST_BADGE_CLASS} />
                ) : null}
                {isPendingApproval(lastMessage) ? (
                    <ApprovalBadge className={LIST_BADGE_CLASS} />
                ) : null}
                {conversation.notifications === 'muted' ? (
                    <BellOff
                        className="size-3.5 shrink-0 opacity-60"
                        aria-label="Muted"
                    />
                ) : null}
                {isUnread ? <SidebarUnreadBadge count={unreadCount} /> : null}
            </Link>
        </SidebarPanelMenuItem>
    );
}
