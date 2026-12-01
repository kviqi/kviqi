import { Deferred, Link, usePage } from '@inertiajs/react';
import { AgentRunStatusPill } from '@/components/agents/agent-run-status-pill';
import { DetailsSectionHeading } from '@/components/inbox/details-section-heading';
import { Skeleton } from '@/components/ui/skeleton';
import { useNow } from '@/hooks/use-now';
import { formatRunDay } from '@/lib/format-run-day';
import { show as showAgent } from '@/routes/agents';
import { show as showTask } from '@/routes/tasks';

type TAgentRunSummaryData = App.Actions.AgentRun.Data.AgentRunSummaryData;

export interface IAgentRecentRunsSectionProps {
    agentPublicId: string;
}

function RunsList() {
    const { agent_runs: runs = [] } = usePage<{
        agent_runs?: TAgentRunSummaryData[];
    }>().props;
    const now = useNow();

    if (runs.length === 0) {
        return (
            <p className="text-xs text-muted-foreground">
                No runs yet. Ask it to do something and its work shows here.
            </p>
        );
    }

    return (
        <ul className="space-y-1">
            {runs.map((run) => {
                const day = run.finished_at ?? run.started_at ?? run.created_at;

                return (
                    <li
                        key={run.public_id}
                        className="flex min-h-8 items-center gap-2"
                    >
                        <AgentRunStatusPill status={run.status} />
                        {run.task_public_id ? (
                            <Link
                                href={showTask(run.task_public_id)}
                                className="min-w-0 flex-1 truncate hover:underline"
                            >
                                {run.task_title}
                            </Link>
                        ) : (
                            <span className="min-w-0 flex-1 truncate">
                                {run.prompt}
                            </span>
                        )}
                        <time
                            dateTime={day}
                            suppressHydrationWarning
                            className="shrink-0 text-xs text-muted-foreground"
                        >
                            {formatRunDay(day, now)}
                        </time>
                    </li>
                );
            })}
        </ul>
    );
}

/**
 * "Recent runs" in a chat with an agent: its latest runs, with a link to all
 * of them on its page. They load after the conversation.
 */
export function AgentRecentRunsSection({
    agentPublicId,
}: IAgentRecentRunsSectionProps) {
    return (
        <section className="space-y-2">
            <DetailsSectionHeading
                title="Recent runs"
                action={
                    <Link
                        href={showAgent(agentPublicId)}
                        className="text-xs text-muted-foreground hover:text-foreground hover:underline"
                    >
                        All runs
                    </Link>
                }
            />
            <Deferred
                data="agent_runs"
                fallback={
                    <div className="space-y-2" aria-busy>
                        <Skeleton className="h-6 w-full animate-pulse" />
                        <Skeleton className="h-6 w-4/5 animate-pulse" />
                        <Skeleton className="h-6 w-3/5 animate-pulse" />
                    </div>
                }
            >
                <RunsList />
            </Deferred>
        </section>
    );
}
