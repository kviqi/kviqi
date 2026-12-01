import type { CSSProperties, ReactNode } from 'react';
import { AddStatusTaskButton } from '@/components/containers/add-status-task-button';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import { formatStatusTotals } from '@/components/containers/task-list-format';
import type {
    TStatusData,
    TStatusSummary,
} from '@/components/containers/types';
import { cn } from '@/lib/utils';

export interface ITaskKanbanLaneFrameProps {
    status: TStatusData;
    count: number;
    summary?: TStatusSummary;
    dropRef(node: HTMLElement | null): void;
    isOver: boolean;
    canAddTasks: boolean;
    draft: ITaskDraftControl;
    children: ReactNode;
}

/** A lane: header with dot, name, count and totals, then the cards. */
export function TaskKanbanLaneFrame({
    status,
    count,
    summary,
    dropRef,
    isOver,
    canAddTasks,
    draft,
    children,
}: ITaskKanbanLaneFrameProps) {
    const totals = formatStatusTotals(status, summary);
    const isDrafting = draft.statusKey === status.key;

    return (
        <section
            aria-label={status.name}
            className={cn(
                // At most as tall as the board; the cards then scroll
                // inside the lane.
                'flex max-h-full w-72 shrink-0 flex-col rounded-xl bg-muted/60',
                status.type === 'done' &&
                    'bg-[color-mix(in_oklab,var(--status)_9%,var(--background))]',
            )}
            style={
                {
                    '--status': status.color ?? 'var(--muted-foreground)',
                } as CSSProperties
            }
        >
            <header className="flex items-center gap-2 px-3.5 pt-3 pb-2.5 text-[13px] font-bold tracking-[0.02em] text-foreground uppercase">
                <span
                    aria-hidden
                    className="size-[9px] shrink-0 rounded-[3px] bg-(--status)"
                />
                <span
                    className={cn(
                        'truncate',
                        status.type === 'closed' && 'line-through',
                    )}
                >
                    {status.name}
                </span>
                <span className="font-medium tracking-normal text-muted-foreground">
                    {count}
                </span>
                {totals ? (
                    <span className="ml-auto text-xs font-medium tracking-normal whitespace-nowrap text-muted-foreground normal-case">
                        {totals}
                    </span>
                ) : null}
            </header>
            <ul
                ref={dropRef}
                className={cn(
                    'flex min-h-16 flex-1 flex-col gap-2 overflow-y-auto rounded-b-xl px-2 pb-2 transition-colors',
                    isOver && 'bg-primary/5',
                )}
            >
                {children}
                {count === 0 && !isDrafting ? (
                    <li className="rounded-[10px] border border-dashed border-border px-3 py-4 text-center text-[13px] text-muted-foreground">
                        No tasks
                    </li>
                ) : null}
            </ul>
            {status.type === 'open' && canAddTasks ? (
                <AddStatusTaskButton
                    statusName={status.name}
                    onClick={() => draft.onStatusKeyChange(status.key)}
                    className="mx-2 mb-2 h-[34px] w-auto px-2.5 text-[13.5px] hover:bg-foreground/5"
                />
            ) : null}
        </section>
    );
}
