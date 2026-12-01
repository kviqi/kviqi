import {
    AgentRunProgressBar,
    AgentWorkingDots,
} from '@/components/agent-runs/agent-run-progress';
import { StopAgentRunButton } from '@/components/agent-runs/stop-agent-run-button';
import { UserAvatar } from '@/components/user-avatar';
import type { IUseAgentRunsReturn } from '@/hooks/use-agent-runs';
import { useNow } from '@/hooks/use-now';
import { formatRunDuration } from '@/lib/agent-run-format';
import { WORKING_STRONG_TEXT_CLASS } from '@/lib/agent-run-status';

export interface ITaskAgentStripProps {
    agentRuns: IUseAgentRunsReturn;
    /** The task says an agent works on it; shown until the runs load. */
    isAgentWorking: boolean;
}

/**
 * "Scout is working on this" in teal under the task's title: what it was
 * asked, how long it has run, how far it is, and Stop. The running time
 * depends on the browser's clock, so it fills in after hydration.
 */
export function TaskAgentStrip({
    agentRuns,
    isAgentWorking,
}: ITaskAgentStripProps) {
    const now = useNow();
    const run = agentRuns.runs.find((item) => item.is_active) ?? null;

    if (run === null && !(isAgentWorking && agentRuns.isLoading)) {
        return null;
    }

    const agentName = run?.agent_name ?? 'An agent';
    const isWaiting = run?.status === 'queued';

    return (
        <div className="mt-3.5 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-[10px] border border-messages-working/30 bg-messages-working/10 py-2 pr-2.5 pl-3 sm:mr-3">
            <UserAvatar
                user={{
                    name: agentName,
                    avatar_emoji: run?.agent_avatar_emoji ?? null,
                }}
                variant="tile"
                className="size-7 shrink-0 rounded-[7px] text-[11px] ring-1 ring-messages-working/30"
            />
            {isWaiting ? null : <AgentWorkingDots />}
            <p
                role="status"
                className={`min-w-0 flex-1 truncate text-sm ${WORKING_STRONG_TEXT_CLASS}`}
            >
                <span className="font-bold">
                    {isWaiting
                        ? `${agentName} is about to start`
                        : `${agentName} is working on this`}
                </span>
                {run?.prompt ? <span> · {run.prompt}</span> : null}
            </p>
            {run?.started_at && now !== null ? (
                <span className="shrink-0 text-[12.5px] text-muted-foreground">
                    Running {formatRunDuration(run.started_at, now)}
                </span>
            ) : null}
            <AgentRunProgressBar percent={run?.progress_percent ?? null} />
            {run ? (
                <StopAgentRunButton
                    agentName={run.agent_name}
                    runPublicId={run.public_id}
                    onStop={agentRuns.stopRun}
                />
            ) : null}
        </div>
    );
}
