import { Repeat } from 'lucide-react';
import { ContainerDot } from '@/components/containers/container-dot';
import { SidebarChatIcon } from '@/components/sidebar/sidebar-chat-icon';
import { UserAvatar } from '@/components/user-avatar';
import type { TBookmarkData } from '@/hooks/use-bookmark';

export interface ISidebarBookmarkIconProps {
    bookmark: TBookmarkData;
    isActive: boolean;
}

/**
 * What leads a bookmark: a project's color dot, a sprint series' repeat
 * arrows (it opens the latest sprint), a channel's `#`, a chat's
 * bubble, or the tile avatar of the person or agent in a direct conversation.
 */
export function SidebarBookmarkIcon({
    bookmark,
    isActive,
}: ISidebarBookmarkIconProps) {
    if (bookmark.kind === 'sprint_series') {
        return (
            <Repeat className="size-4 shrink-0" strokeWidth={1.8} aria-hidden />
        );
    }

    if (bookmark.kind === 'container') {
        return (
            <ContainerDot
                publicId={bookmark.target_public_id}
                className="mx-[3.5px]"
            />
        );
    }

    if (
        bookmark.conversation_kind === 'chat' ||
        bookmark.conversation_kind === 'channel'
    ) {
        return (
            <SidebarChatIcon
                kind={bookmark.conversation_kind}
                isActive={isActive}
                className="w-4"
            />
        );
    }

    return (
        <UserAvatar
            user={{ name: bookmark.name, avatar_emoji: bookmark.avatar_emoji }}
            variant="tile"
            className="-my-0.5 size-5 shrink-0 rounded-[5px] text-[10px]"
        />
    );
}
