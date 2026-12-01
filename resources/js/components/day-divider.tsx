import { messageDayLabel } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

export interface IDayDividerProps {
    iso: string;
    /** Spacing around the line, which differs between chat and task. */
    className?: string;
}

/**
 * "Today", "Yesterday" or the date, between days of a conversation. The label
 * depends on the browser's clock, so it may differ from the server's.
 */
export function DayDivider({ iso, className }: IDayDividerProps) {
    return (
        <div className={cn('flex items-center gap-3', className)}>
            <span aria-hidden className="h-px flex-1 bg-border" />
            <span
                suppressHydrationWarning
                className="rounded-full border border-border bg-background px-3 py-0.5 text-[13px] font-semibold text-foreground/80"
            >
                {messageDayLabel(iso)}
            </span>
            <span aria-hidden className="h-px flex-1 bg-border" />
        </div>
    );
}
