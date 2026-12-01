import { Archive, ArchiveRestore } from 'lucide-react';
import {
    ForYouRowButton,
    forYouRowClass,
} from '@/components/for-you/for-you-row-button';
import { Button } from '@/components/ui/button';
import { useClearLine } from '@/hooks/use-clear-line';
import type { TActivityData } from '@/lib/for-you';
import { markdownPreview } from '@/lib/message-task';
import { cn } from '@/lib/utils';

export interface IForYouLineRowProps {
    line: TActivityData;
    isSelected: boolean;
    onSelect(): void;
}

/**
 * An update that is only to read: who did it, what, and when, with a dot while
 * it is unread. The button beside it clears it, or puts a cleared one back.
 */
export function ForYouLineRow({
    line,
    isSelected,
    onSelect,
}: IForYouLineRowProps) {
    const toggleCleared = useClearLine(line);

    return (
        <li className={forYouRowClass(isSelected)}>
            <span className="flex w-[18px] shrink-0 justify-center pt-3.5">
                {line.is_read ? null : (
                    <span className="size-2 rounded-full bg-primary">
                        <span className="sr-only">Unread</span>
                    </span>
                )}
            </span>
            <ForYouRowButton
                isSelected={isSelected}
                onSelect={onSelect}
                author={{ name: line.actor_name, isAgent: line.from_agent }}
                at={line.created_at}
                headline={
                    <span
                        className={cn(
                            'truncate text-[14.5px]',
                            !line.is_read && 'font-semibold',
                        )}
                    >
                        {line.title}
                    </span>
                }
            >
                <span className="truncate text-[13px] text-muted-foreground">
                    {markdownPreview(line.body)}
                </span>
            </ForYouRowButton>
            <Button
                variant="ghost"
                size="icon"
                aria-label={line.is_archived ? 'Restore' : 'Clear'}
                title={line.is_archived ? 'Restore' : 'Clear'}
                onClick={toggleCleared}
                className="mt-0.5 size-11 shrink-0 text-muted-foreground md:size-8"
            >
                {line.is_archived ? (
                    <ArchiveRestore className="size-4" aria-hidden />
                ) : (
                    <Archive className="size-4" aria-hidden />
                )}
            </Button>
        </li>
    );
}
