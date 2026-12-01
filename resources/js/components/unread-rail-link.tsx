import { AppRailLink } from '@/components/app-rail-link';
import type { IAppRailLinkProps } from '@/components/app-rail-link';
import { formatUnreadCount } from '@/lib/utils';

export interface IUnreadRailLinkProps extends Omit<IAppRailLinkProps, 'badge'> {
    unreadCount: number;
}

/**
 * A rail entry with a red count of unread things, such as Messages and
 * Activity.
 */
export function UnreadRailLink({
    label,
    unreadCount,
    ...linkProps
}: IUnreadRailLinkProps) {
    const hasUnread = unreadCount > 0;

    return (
        <AppRailLink
            {...linkProps}
            label={hasUnread ? `${label}, ${unreadCount} unread` : label}
            badge={
                hasUnread ? (
                    <span
                        aria-hidden
                        className="absolute top-1 right-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-destructive px-1 text-[11px] font-bold text-sidebar-strong ring-2 ring-rail"
                    >
                        {formatUnreadCount(unreadCount)}
                    </span>
                ) : null
            }
        />
    );
}
