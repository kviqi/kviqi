import type { ReactNode } from 'react';
import { ForYouAvatar } from '@/components/for-you/for-you-avatar';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { cn } from '@/lib/utils';

/** A list row's look, tinted while it is open in the detail pane. */
export function forYouRowClass(isSelected: boolean): string {
    return cn(
        'flex items-start gap-3 rounded-xl px-3 py-2.5 transition-colors',
        isSelected
            ? 'bg-primary/8 ring-1 ring-primary/25'
            : 'hover:bg-muted/60',
    );
}

export interface IForYouRowButtonProps {
    isSelected: boolean;
    onSelect(): void;
    author: { name: string | null; isAgent: boolean };
    /** The headline, beside the time on the right. */
    headline: ReactNode;
    /** When it happened. */
    at: string;
    /** The lines under the headline. */
    children?: ReactNode;
}

/**
 * What every row opens in the detail pane with: who it is from, a headline
 * with the time beside it, and what follows.
 */
export function ForYouRowButton({
    isSelected,
    onSelect,
    author,
    headline,
    at,
    children,
}: IForYouRowButtonProps) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-current={isSelected ? 'true' : undefined}
            className="flex min-w-0 flex-1 gap-3 rounded-md text-left focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <ForYouAvatar name={author.name} isAgent={author.isAgent} />
            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                <span className="flex min-w-0 items-center gap-1.5">
                    {headline}
                    <span className="ml-auto shrink-0 text-xs text-muted-foreground">
                        {formatRelativeTime(at)}
                    </span>
                </span>
                {children}
            </span>
        </button>
    );
}
