import { formatCommentTimestamp } from '@/lib/task-comment-helpers';
import { cn } from '@/lib/utils';

export interface IRelativeTimeProps {
    value: string;
    /** `relative` ("5 minutes ago"), or `clock` for the time of day alone. */
    format?: 'relative' | 'clock';
    className?: string;
}

function formatClockTime(value: string): string {
    return new Date(value).toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });
}

/**
 * A timestamp shown as relative time, or as a clock time, with the full date
 * on hover.
 *
 * The server renders it a moment earlier, in its own time zone, so the text can differ from the
 * browser's. `suppressHydrationWarning` lets React keep the browser's version instead of failing
 * hydration for the whole page.
 */
export function RelativeTime({
    value,
    format = 'relative',
    className,
}: IRelativeTimeProps) {
    return (
        <time
            suppressHydrationWarning
            dateTime={value}
            title={new Date(value).toLocaleString()}
            className={cn('text-xs text-muted-foreground', className)}
        >
            {format === 'clock'
                ? formatClockTime(value)
                : formatCommentTimestamp(value)}
        </time>
    );
}
