import type { ReactNode } from 'react';

export interface IDetailsSectionHeadingProps {
    title: string;
    /** A small button on the right, such as "Edit" or "Add". */
    action?: ReactNode;
}

/** A section's heading in a conversation's details, with an optional action. */
export function DetailsSectionHeading({
    title,
    action,
}: IDetailsSectionHeadingProps) {
    return (
        <div className="flex min-h-7 items-center justify-between gap-2">
            <h3 className="text-[13px] font-semibold text-foreground/80">
                {title}
            </h3>
            {action}
        </div>
    );
}
