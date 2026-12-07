import { cn } from '@/lib/utils';

export interface IChatUnreadDotProps {
    count: number;
    className?: string;
}

/**
 * A small dot on a chat in a list while it has unread messages, with the
 * count for screen readers. Nothing when everything is read.
 */
export function ChatUnreadDot({ count, className }: IChatUnreadDotProps) {
    if (count === 0) {
        return null;
    }

    return (
        <span
            className={cn('size-2 shrink-0 rounded-full bg-primary', className)}
        >
            <span className="sr-only">
                {count === 1 ? '1 unread message' : `${count} unread messages`}
            </span>
        </span>
    );
}
