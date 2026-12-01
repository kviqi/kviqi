import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Link } from '@inertiajs/react';
import { ArrowDown, ArrowUp, BookmarkMinus } from 'lucide-react';
import { SidebarBookmarkIcon } from '@/components/sidebar/sidebar-bookmark-icon';
import { sidebarPanelItemClass } from '@/components/sidebar/sidebar-panel-link';
import { SidebarPanelMenuItem } from '@/components/sidebar/sidebar-panel-menu-item';
import { SidebarUnreadBadge } from '@/components/sidebar/sidebar-unread-badge';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { removeBookmark } from '@/hooks/use-bookmark';
import type { TBookmarkData } from '@/hooks/use-bookmark';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { bookmarkHref, bookmarkTabLabel } from '@/lib/bookmark-tabs';
import { cn } from '@/lib/utils';

export interface ISidebarBookmarkItemProps {
    bookmark: TBookmarkData;
    index: number;
    count: number;
    onMove(publicId: string, toIndex: number): void;
}

/**
 * One bookmark: a container links to its page or the bookmarked project tab
 * (named after it), a sprint series to its latest sprint, and a conversation
 * to itself with its unread count. Drag it to reorder, or use its "…" menu
 * (also on right-click) to move or remove it.
 */
export function SidebarBookmarkItem({
    bookmark,
    index,
    count,
    onMove,
}: ISidebarBookmarkItemProps) {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const { setNodeRef, listeners, transform, transition, isDragging } =
        useSortable({ id: bookmark.public_id });
    const isConversation = bookmark.kind === 'conversation';
    const href = bookmarkHref(bookmark);
    // A project's own page is the parent of its tabs, so only its exact address counts.
    const isActive =
        isConversation ||
        (bookmark.container_type === 'project' && bookmark.tab === null)
            ? isCurrentUrl(href)
            : isCurrentOrParentUrl(href);
    const tabLabel = bookmarkTabLabel(bookmark.tab ?? null);
    const unreadCount = bookmark.unread_count ?? 0;

    return (
        <SidebarPanelMenuItem
            ref={setNodeRef}
            style={{ transform: CSS.Translate.toString(transform), transition }}
            className={cn(
                isDragging && 'z-10 rounded-[7px] bg-sidebar shadow-lg',
            )}
            name={bookmark.name}
            menuItems={
                <>
                    <DropdownMenuItem
                        disabled={index === 0}
                        onSelect={() => onMove(bookmark.public_id, index - 1)}
                    >
                        <ArrowUp aria-hidden />
                        Move up
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={index === count - 1}
                        onSelect={() => onMove(bookmark.public_id, index + 1)}
                    >
                        <ArrowDown aria-hidden />
                        Move down
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem onSelect={() => removeBookmark(bookmark)}>
                        <BookmarkMinus aria-hidden />
                        Remove bookmark
                    </DropdownMenuItem>
                </>
            }
            {...listeners}
        >
            <Link
                href={href}
                prefetch={!isConversation}
                draggable={false}
                aria-current={isActive ? 'page' : undefined}
                className={cn(
                    sidebarPanelItemClass(isActive, true),
                    isDragging && 'pointer-events-none',
                )}
            >
                <SidebarBookmarkIcon bookmark={bookmark} isActive={isActive} />
                <span className="min-w-0 flex-1 truncate">
                    {bookmark.name}
                    {tabLabel ? (
                        <span className="text-sidebar-muted">
                            {' · '}
                            {tabLabel}
                        </span>
                    ) : null}
                </span>
                {unreadCount > 0 ? (
                    <SidebarUnreadBadge count={unreadCount} />
                ) : null}
            </Link>
        </SidebarPanelMenuItem>
    );
}
