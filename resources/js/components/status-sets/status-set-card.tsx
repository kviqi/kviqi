import { Link } from '@inertiajs/react';
import type { CSSProperties } from 'react';
import { groupStatuses } from '@/components/status-sets/status-groups';
import type { TStatusSetData } from '@/components/status-sets/types';
import { replacePageUrlOnClick } from '@/lib/replace-page-url';
import { cn } from '@/lib/utils';
import { index as statusSetsIndex } from '@/routes/status-sets';

export interface IStatusSetCardProps {
    statusSet: TStatusSetData;
    isSelected: boolean;
}

const VISIBLE_CONTAINER_NAMES = 2;

function usedByLabel(containers: TStatusSetData['containers']): string {
    if (containers.length === 0) {
        return 'Not used yet';
    }

    const names = containers
        .slice(0, VISIBLE_CONTAINER_NAMES)
        .map((container) => container.name);
    const hiddenCount = containers.length - names.length;

    return [...names, ...(hiddenCount > 0 ? [`${hiddenCount} more`] : [])].join(
        ' · ',
    );
}

/**
 * A set in the list: its name, how many statuses, a strip with one segment
 * per status, and which projects use it. Picking it only changes the URL;
 * the sets are already on the page.
 */
export function StatusSetCard({ statusSet, isSelected }: IStatusSetCardProps) {
    const { open, active, closed, done } = groupStatuses(statusSet.statuses);
    const orderedStatuses = [...open, ...active, ...done, ...closed];
    const count = statusSet.statuses.length;
    const href = statusSetsIndex.url({ query: { set: statusSet.key } });

    return (
        <Link
            href={href}
            onClick={(event) => replacePageUrlOnClick(event, href)}
            aria-current={isSelected ? 'page' : undefined}
            className={cn(
                'flex flex-col gap-2 rounded-[10px] border bg-card px-3.5 py-3 text-foreground transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                isSelected
                    ? 'border-primary ring-[3px] ring-primary/15'
                    : 'border-border hover:border-foreground/20',
            )}
        >
            <span className="flex items-center gap-2">
                <span className="truncate text-[15px] font-semibold">
                    {statusSet.name}
                </span>
                <span className="ml-auto shrink-0 text-[12.5px] text-muted-foreground">
                    {count === 1 ? '1 status' : `${count} statuses`}
                </span>
            </span>
            <span
                aria-hidden
                className="flex h-1.5 gap-0.5 overflow-hidden rounded-full bg-muted"
            >
                {orderedStatuses.map((status) => (
                    <span
                        key={status.key}
                        className="flex-1 bg-(--status)"
                        style={
                            {
                                '--status':
                                    status.color ?? 'var(--muted-foreground)',
                            } as CSSProperties
                        }
                    />
                ))}
            </span>
            <span className="truncate text-[12.5px] text-muted-foreground">
                {usedByLabel(statusSet.containers)}
            </span>
        </Link>
    );
}
