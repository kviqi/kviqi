import { TaskAgentWaitingRow } from '@/components/agent-runs/task-agent-waiting-row';
import type { IUseAgentRunsReturn } from '@/hooks/use-agent-runs';

export interface ITaskAgentWaitingStripProps {
    agentRuns: IUseAgentRunsReturn;
}

/**
 * Agents waiting on the task, under its title: one with a question in the
 * comments, or one with a plan to start, one line each.
 */
export function TaskAgentWaitingStrip({
    agentRuns,
}: ITaskAgentWaitingStripProps) {
    if (agentRuns.agentStates.length === 0) {
        return null;
    }

    return (
        <ul aria-label="Agents waiting" className="mt-3.5 grid gap-2 sm:mr-3">
            {agentRuns.agentStates.map((state) => (
                <TaskAgentWaitingRow
                    key={state.agent_public_id}
                    state={state}
                    isStarting={
                        agentRuns.startingWorkFor === state.agent_public_id
                    }
                    onStartWork={() =>
                        void agentRuns.startWork(
                            state.agent_public_id,
                            state.agent_name,
                        )
                    }
                />
            ))}
        </ul>
    );
}
