import { Link, router } from '@inertiajs/react';
import { StopAgentRunButton } from '@/components/agent-runs/stop-agent-run-button';
import { RelativeTime } from '@/components/relative-time';
import { Button } from '@/components/ui/button';
import { useStopAgentRun } from '@/hooks/use-stop-agent-run';
import type { TChatAgentData } from '@/lib/chat-agents';
import { show as showAgent } from '@/routes/agents';
import { show as showTask } from '@/routes/tasks';

const reloadAgentState = (): void => {
    router.reload({
        only: ['chat_agents', 'conversation', 'agent_runs'],
        showProgress: false,
    });
};

/** What the agent is doing when there is no task to name. */
function nowLabel(
    name: string,
    hasVisibleRun: boolean,
    isAnsweringHere: boolean,
): string {
    if (isAnsweringHere) {
        return `${name} is answering you`;
    }

    return hasVisibleRun
        ? `${name} is working`
        : `${name} is busy with someone else’s work`;
}

export interface IAgentNowBarProps {
    chatAgent: TChatAgentData;
    /** An answer here is under way, so the working row below offers Stop. */
    isAnsweringHere: boolean;
}

/**
 * Under an agent's chat header while it works: the task it is on with a
 * link, when the run started, and Stop for your own agent's run elsewhere.
 */
export function AgentNowBar({ chatAgent, isAnsweringHere }: IAgentNowBarProps) {
    const { agent, active_run: run } = chatAgent;
    const { stopRun } = useStopAgentRun(reloadAgentState);
    const startedAt = run?.started_at ?? run?.created_at ?? null;

    return (
        <div
            role="status"
            className="mx-3 mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-[10px] border border-messages-working/40 bg-messages-working/8 px-3.5 py-2.5 sm:mx-5"
        >
            <span
                aria-hidden
                className="size-2 shrink-0 rounded-full bg-messages-working ring-4 ring-messages-working/20"
            />
            <p className="min-w-0 flex-1 text-sm">
                {run?.task_public_id && run.task_title ? (
                    <>
                        <span className="font-semibold">Working on</span>{' '}
                        <Link
                            href={showTask(run.task_public_id)}
                            className="font-medium text-primary underline-offset-4 hover:underline"
                        >
                            {run.task_title}
                        </Link>
                    </>
                ) : (
                    <span className="font-semibold">
                        {nowLabel(agent.name, run !== null, isAnsweringHere)}
                    </span>
                )}
                {startedAt ? (
                    <span className="text-muted-foreground">
                        {' · started '}
                        <RelativeTime value={startedAt} />
                    </span>
                ) : null}
            </p>
            <Button asChild variant="outline" size="sm" className="h-8">
                <Link href={showAgent(agent.public_id)}>Open runs</Link>
            </Button>
            {run && agent.is_own && !isAnsweringHere ? (
                <StopAgentRunButton
                    agentName={agent.name}
                    runPublicId={run.public_id}
                    onStop={stopRun}
                    className="h-8"
                />
            ) : null}
        </div>
    );
}
