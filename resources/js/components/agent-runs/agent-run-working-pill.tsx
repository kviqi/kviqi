import { AgentWorkingDots } from '@/components/agent-runs/agent-run-progress';
import { StopAgentRunButton } from '@/components/agent-runs/stop-agent-run-button';
import type { TAgentRunData } from '@/hooks/use-agent-runs';
import { agentRunProgressLabel } from '@/lib/agent-run-format';

export interface IAgentRunWorkingPillProps {
    run: TAgentRunData;
    onStop(runPublicId: string): Promise<void>;
}

/** "Scout is working · Progress 62%" in a soft pill, with Stop. */
export function AgentRunWorkingPill({
    run,
    onStop,
}: IAgentRunWorkingPillProps) {
    return (
        <div className="mt-2 flex w-fit max-w-full min-w-0 items-center gap-2.5 rounded-full border border-border bg-muted py-1 pr-1 pl-3.5">
            {run.status === 'running' ? <AgentWorkingDots /> : null}
            <span
                role="status"
                className="min-w-0 truncate text-[13.5px] text-foreground/80"
            >
                {run.status === 'running'
                    ? `${run.agent_name} is working · ${agentRunProgressLabel(run)}`
                    : agentRunProgressLabel(run)}
            </span>
            <StopAgentRunButton
                agentName={run.agent_name}
                runPublicId={run.public_id}
                onStop={onStop}
                className="rounded-full border-border"
            />
        </div>
    );
}
