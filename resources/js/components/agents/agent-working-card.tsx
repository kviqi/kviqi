import { Link, router } from '@inertiajs/react';
import { useId } from 'react';
import { AgentWorkingDots } from '@/components/agent-runs/agent-run-progress';
import { StopAgentRunButton } from '@/components/agent-runs/stop-agent-run-button';
import { AgentRunContainer } from '@/components/agents/agent-run-container';
import { Button } from '@/components/ui/button';
import { useNow } from '@/hooks/use-now';
import { useStopAgentRun } from '@/hooks/use-stop-agent-run';
import { WORKING_STRONG_TEXT_CLASS } from '@/lib/agent-run-status';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { cn } from '@/lib/utils';
import { show as showTask } from '@/routes/tasks';

type TAgentRunSummaryData = App.Actions.AgentRun.Data.AgentRunSummaryData;

const reloadAgentPage = (): void => {
    router.reload({ only: ['agent', 'runs'] });
};

/** "Started 12 minutes ago", "Started yesterday" or "Started Nov 9". */
function startedText(startedAt: string, now: Date): string {
    const relative = formatRelativeTime(startedAt, now);

    return `Started ${/^[A-Z][a-z]+$|^Just now$/.test(relative) ? relative.toLowerCase() : relative}`;
}

export interface IAgentWorkingCardProps {
    agentName: string;
    run: TAgentRunSummaryData;
}

/** The teal "Scout is working" card: what the agent is on right now. */
export function AgentWorkingCard({ agentName, run }: IAgentWorkingCardProps) {
    const now = useNow();
    const headingId = useId();
    const { stopRun } = useStopAgentRun(reloadAgentPage);
    const startedAt = run.started_at;

    return (
        <section
            aria-labelledby={headingId}
            className="rounded-xl border border-messages-working/35 bg-messages-working/6 px-4.5 py-4"
        >
            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                <AgentWorkingDots />
                <h2
                    id={headingId}
                    className={cn(
                        'text-sm font-semibold',
                        WORKING_STRONG_TEXT_CLASS,
                    )}
                >
                    {agentName} is working
                </h2>
                <span className="text-[13px] text-muted-foreground">
                    {startedAt === null
                        ? 'Waiting for the machine to pick it up'
                        : now !== null
                          ? startedText(startedAt, now)
                          : null}
                </span>
            </div>
            {run.task_public_id !== null ? (
                <Link
                    href={showTask(run.task_public_id)}
                    className="mt-2.5 block rounded-sm text-[17px] font-semibold hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    {run.task_title ?? 'Untitled task'}
                </Link>
            ) : (
                <p className="mt-2.5 line-clamp-2 text-[15px] font-medium">
                    {run.prompt}
                </p>
            )}
            <AgentRunContainer run={run} asLink className="mt-1" />
            <div className="mt-3 flex flex-wrap gap-2">
                {run.task_public_id !== null ? (
                    <Button
                        variant="outline"
                        size="sm"
                        className="h-11 md:h-8"
                        asChild
                    >
                        <Link href={showTask(run.task_public_id)}>
                            Open task
                        </Link>
                    </Button>
                ) : null}
                <StopAgentRunButton
                    agentName={agentName}
                    runPublicId={run.public_id}
                    onStop={stopRun}
                    className="ml-auto md:h-8 pointer-coarse:h-11"
                />
            </div>
        </section>
    );
}
