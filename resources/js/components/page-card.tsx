import type { ReactNode } from 'react';
import { useId } from 'react';
import { cn } from '@/lib/utils';

export interface IPageCardProps {
    title: string;
    /** A quiet note beside the title. */
    note?: ReactNode;
    /** On the right of the title row, such as a link or a total. */
    aside?: ReactNode;
    className?: string;
    /** Lines the title up with rows that bring their own padding. */
    headerClassName?: string;
    children: ReactNode;
}

/**
 * A section on Home or an agent's page: a bordered card with a bold title and
 * its note.
 */
export function PageCard({
    title,
    note,
    aside,
    className,
    headerClassName,
    children,
}: IPageCardProps) {
    const headingId = useId();

    return (
        <section
            aria-labelledby={headingId}
            className={cn(
                'min-w-0 rounded-xl border border-border bg-card p-4 text-card-foreground',
                className,
            )}
        >
            <div
                className={cn(
                    'flex flex-wrap items-baseline gap-x-2.5 gap-y-1',
                    headerClassName,
                )}
            >
                <h2 id={headingId} className="text-base font-bold">
                    {title}
                </h2>
                {note ? (
                    <span className="text-[13px] text-muted-foreground">
                        {note}
                    </span>
                ) : null}
                {aside ? <div className="ml-auto shrink-0">{aside}</div> : null}
            </div>
            {children}
        </section>
    );
}
