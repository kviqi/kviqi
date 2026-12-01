import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export interface ITaskSheetSectionHeadingProps {
    id?: string;
    className?: string;
    children: ReactNode;
}

/** A 13px semibold muted heading for a section of the task sheet. */
export function TaskSheetSectionHeading({
    id,
    className,
    children,
}: ITaskSheetSectionHeadingProps) {
    return (
        <h3
            id={id}
            className={cn(
                'text-[13px] font-semibold text-muted-foreground',
                className,
            )}
        >
            {children}
        </h3>
    );
}
