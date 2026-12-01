import { Lock, MessageCircle, Users } from 'lucide-react';
import type { TConversationData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

/**
 * A public channel's `#`, a private channel's lock, a chat with others'
 * people, or a chat of your own's speech bubble.
 */
export type TSidebarChatIconKind =
    | 'channel'
    | 'private-channel'
    | 'group-chat'
    | 'chat';

/** The icon for a channel or chat; null for a direct conversation. */
export function conversationIconKind(
    conversation: TConversationData,
): TSidebarChatIconKind | null {
    if (conversation.kind === 'channel') {
        return conversation.visibility === 'private'
            ? 'private-channel'
            : 'channel';
    }

    if (conversation.kind === 'chat') {
        return conversation.people_count > 1 ? 'group-chat' : 'chat';
    }

    return null;
}

export interface ISidebarChatIconProps {
    kind: TSidebarChatIconKind;
    isActive: boolean;
    /** Its width, to line up with the avatars beside it. */
    className?: string;
}

/** What leads a channel or chat in the dark panel. Decorative. */
export function SidebarChatIcon({
    kind,
    isActive,
    className,
}: ISidebarChatIconProps) {
    const iconClass = 'mx-auto size-[15px]';

    return (
        <span
            aria-hidden
            className={cn(
                'flex shrink-0 justify-center text-center',
                isActive ? 'opacity-85' : 'opacity-60',
                kind === 'channel' && 'font-semibold',
                className,
            )}
        >
            {kind === 'channel' ? '#' : null}
            {kind === 'private-channel' ? (
                <Lock
                    className={cn(iconClass, 'size-[13px]')}
                    strokeWidth={2}
                />
            ) : null}
            {kind === 'group-chat' ? (
                <Users className={iconClass} strokeWidth={1.8} />
            ) : null}
            {kind === 'chat' ? (
                <MessageCircle className={iconClass} strokeWidth={1.8} />
            ) : null}
        </span>
    );
}
