import { formatUnreadCount } from '@/lib/utils';

export interface ISidebarUnreadBadgeProps {
    count: number;
}

/** The count of unread messages beside a conversation in the dark panel. */
export function SidebarUnreadBadge({ count }: ISidebarUnreadBadgeProps) {
    return (
        <span className="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1.5 text-xs font-bold text-primary-foreground">
            {formatUnreadCount(count)}
            <span className="sr-only"> unread</span>
        </span>
    );
}
