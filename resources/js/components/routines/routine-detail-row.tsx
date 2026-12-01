import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export interface IRoutineDetailRowProps {
    label: string;
    /** `compact` is for a narrower card, such as an approval. */
    size?: 'default' | 'compact';
    children: ReactNode;
}

/** One label and value in a routine's details list (`<dl>`). */
export function RoutineDetailRow({
    label,
    size = 'default',
    children,
}: IRoutineDetailRowProps) {
    return (
        <div
            className={cn(
                'grid gap-3',
                size === 'compact'
                    ? 'grid-cols-[88px_minmax(0,1fr)] gap-2'
                    : 'grid-cols-[96px_minmax(0,1fr)]',
            )}
        >
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="min-w-0 break-words">{children}</dd>
        </div>
    );
}
