import { ArrowRight } from 'lucide-react';
import { groupStatuses } from '@/components/status-sets/status-groups';
import { StatusPill } from '@/components/status-sets/status-pill';
import type { TStatusData } from '@/components/status-sets/types';

export interface IStatusFlowProps {
    statuses: TStatusData[];
}

/**
 * "How a task moves": open, active and done statuses in order, joined by
 * arrows, then the closed ones after "or", struck through.
 */
export function StatusFlow({ statuses }: IStatusFlowProps) {
    const groups = groupStatuses(statuses);
    const path = [...groups.open, ...groups.active, ...groups.done];

    return (
        <section aria-labelledby="status-flow-heading">
            <h2
                id="status-flow-heading"
                className="mb-2 text-[12.5px] font-semibold text-muted-foreground"
            >
                How a task moves
            </h2>
            <ol className="flex flex-wrap items-center gap-1.5">
                {path.map((status, index) => (
                    <li key={status.key} className="flex items-center gap-1.5">
                        {index > 0 ? (
                            <ArrowRight
                                aria-hidden
                                className="size-3.5 text-muted-foreground/60"
                            />
                        ) : null}
                        <StatusPill name={status.name} color={status.color} />
                    </li>
                ))}
                {groups.closed.length > 0 ? (
                    <li className="ml-1.5 text-[13px] text-muted-foreground">
                        or
                    </li>
                ) : null}
                {groups.closed.map((status) => (
                    <li key={status.key}>
                        <StatusPill
                            name={status.name}
                            color={status.color}
                            isStruck
                        />
                    </li>
                ))}
            </ol>
        </section>
    );
}
