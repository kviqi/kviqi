import type { ReactNode } from 'react';
import { useId } from 'react';
import { cn } from '@/lib/utils';

export interface IForYouSectionProps {
    title: string;
    count: number;
    /** Warm, for what waits on the person. */
    isUrgent?: boolean;
    /** Beside the title, such as "Clear all". */
    action?: ReactNode;
    children: ReactNode;
}

/** One part of the For you list, such as "Needs you" or "Updates". */
export function ForYouSection({
    title,
    count,
    isUrgent = false,
    action,
    children,
}: IForYouSectionProps) {
    const headingId = useId();

    return (
        <section aria-labelledby={headingId} className="flex flex-col gap-1.5">
            <div className="flex min-h-9 items-center justify-between gap-2 px-1.5">
                <h2
                    id={headingId}
                    className={cn(
                        'flex items-center gap-2 text-[13px] font-semibold',
                        isUrgent ? 'text-foreground' : 'text-muted-foreground',
                    )}
                >
                    {isUrgent ? (
                        <span
                            aria-hidden
                            className="size-2 rounded-full bg-warning"
                        />
                    ) : null}
                    {title}
                    <span className="font-medium text-muted-foreground">
                        {count}
                    </span>
                </h2>
                {action}
            </div>
            {children}
        </section>
    );
}
