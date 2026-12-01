import { Link } from '@inertiajs/react';
import { ForYouRowButton } from '@/components/for-you/for-you-row-button';
import { Button } from '@/components/ui/button';
import { useClearLine } from '@/hooks/use-clear-line';
import { needsActionLabel } from '@/lib/for-you';
import type { TActivityData } from '@/lib/for-you';
import { markdownPreview } from '@/lib/message-task';
import { cn } from '@/lib/utils';
import { open as openActivity } from '@/routes/activity';

export interface IForYouNeedsCardProps {
    line: TActivityData;
    isSelected: boolean;
    onSelect(): void;
}

/**
 * An agent's question or plan waiting on the person, on a warm card with the
 * way to answer it, until they answer or clear it.
 */
export function ForYouNeedsCard({
    line,
    isSelected,
    onSelect,
}: IForYouNeedsCardProps) {
    const clear = useClearLine(line);

    return (
        <li
            className={cn(
                'flex flex-col gap-2.5 rounded-xl border p-3.5 transition-colors',
                isSelected
                    ? 'border-warning bg-warning/15'
                    : 'border-warning/40 bg-warning/8',
            )}
        >
            <ForYouRowButton
                isSelected={isSelected}
                onSelect={onSelect}
                author={{ name: line.actor_name, isAgent: line.from_agent }}
                at={line.created_at}
                headline={
                    <span className="truncate text-[14.5px] font-semibold">
                        {line.title}
                    </span>
                }
            >
                <span className="line-clamp-2 text-[13.5px] text-foreground/80">
                    {markdownPreview(line.body)}
                </span>
            </ForYouRowButton>
            <div className="flex flex-wrap gap-2 pl-11">
                <Button asChild size="sm">
                    <Link href={openActivity(line.id)}>
                        {needsActionLabel(line)}
                    </Link>
                </Button>
                <Button size="sm" variant="outline" onClick={clear}>
                    Clear
                </Button>
            </div>
        </li>
    );
}
