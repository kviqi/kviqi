import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AgentRunContainer } from '@/components/agents/agent-run-container';
import { AgentRunStatusPill } from '@/components/agents/agent-run-status-pill';
import { formatCost } from '@/lib/format-cost';
import { formatRunDay } from '@/lib/format-run-day';
import { cn } from '@/lib/utils';
import { show as showTask } from '@/routes/tasks';

type TAgentRunSummaryData = App.Actions.AgentRun.Data.AgentRunSummaryData;

const ROW_CLASS =
    'grid min-h-11 grid-cols-[84px_minmax(0,1fr)] items-center gap-x-2.5 gap-y-0.5 rounded-[7px] px-2.5 py-2 text-[14.5px] md:grid-cols-[84px_minmax(0,1fr)_150px_56px_56px] md:py-1';

export interface IAgentRunListRowProps {
    run: TAgentRunSummaryData;
    now: Date | null;
}

/**
 * One past run: its status, the task, the project, the day and the cost.
 * The whole row opens the task when there is one.
 */
export function AgentRunListRow({ run, now }: IAgentRunListRowProps) {
    const day = run.finished_at ?? run.started_at ?? run.created_at;
    const content: ReactNode = (
        <>
            <AgentRunStatusPill
                status={run.status}
                className="justify-self-start"
            />
            <span className="truncate font-medium">
                {run.task_title ?? run.prompt}
            </span>
            <span className="col-start-2 flex min-w-0 items-center gap-2 text-[13px] text-muted-foreground md:contents">
                <span className="min-w-0">
                    <AgentRunContainer run={run} />
                </span>
                <time
                    dateTime={day}
                    suppressHydrationWarning
                    className="shrink-0 before:content-['·_'] md:before:content-none"
                >
                    {formatRunDay(day, now)}
                </time>
                <span className="shrink-0 before:content-['·_'] md:text-right md:before:content-none">
                    {run.cost_usd === null ? (
                        <>
                            <span aria-hidden>—</span>
                            <span className="sr-only">No cost</span>
                        </>
                    ) : (
                        formatCost(run.cost_usd)
                    )}
                </span>
            </span>
        </>
    );

    return (
        <li>
            {run.task_public_id !== null ? (
                <Link
                    href={showTask(run.task_public_id)}
                    className={cn(
                        ROW_CLASS,
                        'transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                    )}
                >
                    {content}
                </Link>
            ) : (
                <div className={ROW_CLASS}>{content}</div>
            )}
        </li>
    );
}
