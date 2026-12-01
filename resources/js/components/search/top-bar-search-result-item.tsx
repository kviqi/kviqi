import { Link } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { searchHitHref } from '@/lib/search-hit-href';
import type { TSearchHitData } from '@/lib/search-hit-href';
import { cn } from '@/lib/utils';

export interface ITopBarSearchResultItemProps {
    hit: TSearchHitData;
    isActive: boolean;
    id: string;
    onNavigate(): void;
    onHover(): void;
}

export function TopBarSearchResultItem({
    hit,
    isActive,
    id,
    onNavigate,
    onHover,
}: ITopBarSearchResultItemProps) {
    const secondary = hit.snippet ?? hit.subtitle;

    return (
        <li role="none">
            <Link
                id={id}
                href={searchHitHref(hit)}
                role="option"
                aria-selected={isActive}
                onClick={onNavigate}
                onMouseEnter={onHover}
                className={cn(
                    'flex w-full items-start gap-2 rounded-md px-2 py-2 text-left text-sm outline-none',
                    'focus-visible:ring-2 focus-visible:ring-ring',
                    isActive
                        ? 'bg-accent text-accent-foreground'
                        : 'text-foreground hover:bg-accent/60',
                )}
                prefetch
            >
                <span className="min-w-0 flex-1">
                    <span className="flex items-center gap-1.5 truncate font-medium">
                        {hit.title}
                        {hit.is_completed ? (
                            <CheckCircle2
                                className="size-3.5 shrink-0 text-muted-foreground"
                                aria-label="Completed"
                            />
                        ) : null}
                    </span>
                    {secondary ? (
                        <span className="mt-0.5 line-clamp-2 text-xs text-muted-foreground">
                            {secondary}
                        </span>
                    ) : null}
                </span>
            </Link>
        </li>
    );
}
