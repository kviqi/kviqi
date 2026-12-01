import { ChevronDown } from 'lucide-react';
import { formatStatusTotals } from '@/components/containers/task-list-format';
import type {
    TStatusData,
    TStatusSummary,
} from '@/components/containers/types';
import { StatusPill } from '@/components/status-sets/status-pill';
import { cn } from '@/lib/utils';

export interface ITaskStatusSectionHeaderProps {
    status: TStatusData;
    count: number;
    summary?: TStatusSummary;
    isOpen: boolean;
}

/** Chevron, status pill and count, with the estimate and points on the right. */
export function TaskStatusSectionHeader({
    status,
    count,
    summary,
    isOpen,
}: ITaskStatusSectionHeaderProps) {
    const totals = formatStatusTotals(status, summary);

    return (
        <>
            <ChevronDown
                aria-hidden
                strokeWidth={2.4}
                className={cn(
                    'size-3 shrink-0 text-muted-foreground transition-transform',
                    !isOpen && '-rotate-90',
                )}
            />
            <StatusPill
                name={status.name}
                color={status.color}
                type={status.type}
                className="uppercase"
            />
            <span className="text-[13px] font-medium text-muted-foreground">
                {count}
                <span className="sr-only">
                    {count === 1 ? ' task' : ' tasks'}
                </span>
            </span>
            {totals ? (
                <span className="ml-auto hidden text-[12.5px] text-muted-foreground sm:inline">
                    {totals}
                </span>
            ) : null}
        </>
    );
}
