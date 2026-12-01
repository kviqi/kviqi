import { useDroppable } from '@dnd-kit/core';
import {
    SortableContext,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { AddStatusRow } from '@/components/status-sets/add-status-row';
import { StatusBar } from '@/components/status-sets/status-bar';
import type { TStatusData, TStatusType } from '@/components/status-sets/types';
import { cn } from '@/lib/utils';

export interface IStatusGroupProps {
    type: TStatusType;
    label: string;
    hint: string;
    statuses: TStatusData[];
    statusSetKey: string;
    /** The status new tasks start in, marked in its row. */
    firstOpenKey: string | null;
    onDeleteStatus(status: TStatusData): void;
}

/** One status group as a card: its statuses, then a quiet add row. */
export function StatusGroup({
    type,
    label,
    hint,
    statuses,
    statusSetKey,
    firstOpenKey,
    onDeleteStatus,
}: IStatusGroupProps) {
    const { setNodeRef, isOver } = useDroppable({ id: `group-${type}` });
    const nextSortOrder =
        statuses.length === 0
            ? 0
            : Math.max(...statuses.map((status) => status.sort_order)) + 1;

    return (
        <section
            aria-label={label}
            className={cn(
                'rounded-xl border border-border bg-card transition-colors',
                isOver && 'border-primary/40 bg-muted/40',
            )}
        >
            <header className="flex flex-wrap items-baseline gap-x-2 px-3.5 pt-3 pb-1.5">
                <h3 className="text-sm font-bold text-foreground">{label}</h3>
                <p className="text-[12.5px] text-muted-foreground">{hint}</p>
            </header>
            <SortableContext
                items={statuses.map((status) => status.key)}
                strategy={verticalListSortingStrategy}
            >
                <div ref={setNodeRef} className="min-h-10 px-1.5">
                    {statuses.length === 0 ? (
                        <p className="flex h-10 items-center px-2.5 text-[13.5px] text-muted-foreground">
                            Nothing in {label} yet. Drag a status here.
                        </p>
                    ) : (
                        statuses.map((status) => (
                            <StatusBar
                                key={`${status.key}:${status.name}:${status.color ?? ''}`}
                                status={status}
                                isFirstOpen={status.key === firstOpenKey}
                                onDelete={() => onDeleteStatus(status)}
                            />
                        ))
                    )}
                </div>
            </SortableContext>
            <AddStatusRow
                statusSetKey={statusSetKey}
                type={type}
                label={label}
                nextSortOrder={nextSortOrder}
            />
        </section>
    );
}
