import type { ReactNode } from 'react';
import { ForYouAvatar } from '@/components/for-you/for-you-avatar';
import { cn } from '@/lib/utils';

/** The columns a row and the list's header share. */
export const FOR_YOU_ROW_COLUMNS =
    'grid grid-cols-[30px_minmax(0,1fr)] gap-x-2.5 md:grid-cols-[30px_minmax(160px,1.1fr)_minmax(0,1.6fr)_120px]';

export interface IForYouRowProps {
    isSelected: boolean;
    isNew: boolean;
    onSelect(): void;
    author: { name: string | null; isAgent: boolean };
    title: string;
    /** Beside the title, such as "17 updates". */
    titleAside?: ReactNode;
    /** The middle column: the newest change, with its pill. */
    latest: ReactNode;
    project: ReactNode;
    /** On the right; the actions take its place on hover. */
    time: ReactNode;
    actions: ReactNode;
}

/**
 * One slim For you row: new dot and avatar, title, the newest change, project
 * and time. Its buttons show on hover, where the time was; on touch screens
 * they always show. Selected rows are grey and new ones bold with a blue dot,
 * so the two never look alike.
 */
export function ForYouRow({
    isSelected,
    isNew,
    onSelect,
    author,
    title,
    titleAside,
    latest,
    project,
    time,
    actions,
}: IForYouRowProps) {
    return (
        <li
            className={cn(
                'group relative flex min-h-11 items-center gap-2 border-b border-border/60 pr-2 pl-3 transition-colors md:pl-4',
                isSelected ? 'bg-muted' : 'hover:bg-muted/50',
            )}
        >
            <button
                type="button"
                onClick={onSelect}
                aria-current={isSelected ? 'true' : undefined}
                className={cn(
                    FOR_YOU_ROW_COLUMNS,
                    'min-h-11 min-w-0 flex-1 items-center py-1.5 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset',
                )}
            >
                <span className="flex items-center gap-1.5">
                    <span
                        className={cn(
                            'size-1.5 shrink-0 rounded-full',
                            isNew ? 'bg-primary' : 'bg-transparent',
                        )}
                    />
                    <span className="sr-only">{isNew ? 'New: ' : ''}</span>
                    <ForYouAvatar
                        name={author.name}
                        isAgent={author.isAgent}
                        size="sm"
                    />
                </span>
                <span className="flex min-w-0 items-center gap-2">
                    <span
                        className={cn(
                            'truncate text-[13.5px]',
                            isNew
                                ? 'font-semibold text-foreground'
                                : 'text-foreground/80',
                        )}
                    >
                        {title}
                    </span>
                    {titleAside}
                </span>
                <span className="hidden min-w-0 items-center gap-2 text-[13px] text-muted-foreground md:flex">
                    {latest}
                </span>
                <span className="hidden min-w-0 items-center gap-1.5 text-[13px] text-muted-foreground md:flex">
                    {project}
                </span>
            </button>
            <span className="relative flex min-w-[92px] shrink-0 items-center justify-end">
                <span className="hidden text-xs whitespace-nowrap text-muted-foreground transition-opacity group-focus-within:opacity-0 group-hover:opacity-0 group-has-[[data-state=open]]:opacity-0 [@media(hover:hover)]:inline">
                    {time}
                </span>
                <span className="flex items-center gap-0.5 reveal-on-hover [@media(hover:hover)]:absolute [@media(hover:hover)]:right-0">
                    {actions}
                </span>
            </span>
        </li>
    );
}

/** A tiny "17 updates" beside a row's title. */
export function ForYouRowCount({ label }: { label: string }) {
    return (
        <span className="shrink-0 rounded-full bg-muted px-1.5 py-px text-[11px] text-muted-foreground">
            {label}
        </span>
    );
}
