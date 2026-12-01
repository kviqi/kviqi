import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';
import { usePollWhile } from '@/hooks/use-poll-while';
import { useRealtimeConnected } from '@/hooks/use-realtime-connected';
import { useStartAgentWork } from '@/hooks/use-start-agent-work';
import type { IUseStartAgentWorkReturn } from '@/hooks/use-start-agent-work';
import { useStopAgentRun } from '@/hooks/use-stop-agent-run';
import { useThrottledCallback } from '@/hooks/use-throttled-callback';
import type { TAgentData } from '@/lib/agent-kinds';
import { isChangeAbout, onWorkspaceChange } from '@/lib/workspace-realtime';
import {
    index as agentRunsIndex,
    store as storeAgentRun,
} from '@/routes/tasks/agent-runs';

export type TAgentRunData = App.Actions.AgentRun.Data.AgentRunData;
export type TTaskAgentStateData =
    App.Actions.AgentQuestion.Data.TaskAgentStateData;

/** The least time between two refetches that realtime events cause. */
const REALTIME_REFETCH_WAIT_MS = 2500;

type TAgentPanelData = App.Actions.AgentRun.Data.TaskAgentPanelData;
type TCreateAgentRunPayload = App.Actions.AgentRun.Data.CreateAgentRunData;

export interface IUseAgentRunsReturn {
    runs: TAgentRunData[];
    /** Agents waiting on this task, such as for an answer to their question. */
    agentStates: TTaskAgentStateData[];
    /** The agents you can ask, or null until `loadAgents` fetched them. */
    agents: TAgentData[] | null;
    totalCostUsd: number;
    isLoading: boolean;
    isStarting: boolean;
    /** Fetches the agents once; later calls keep the list already loaded. */
    loadAgents(): void;
    startRun(payload: TCreateAgentRunPayload): Promise<boolean>;
    stopRun(runPublicId: string): Promise<void>;
    /** Starts the work an agent planned, once you are happy with its plan. */
    startWork: IUseStartAgentWorkReturn['startWork'];
    /** The agent whose Start work is posting, if any. */
    startingWorkFor: string | null;
}

/**
 * A task's agent runs, kept live: refetched on the task's realtime run
 * changes, and polled while one is active on servers without Reverb.
 */
export function useAgentRuns(taskPublicId: string): IUseAgentRunsReturn {
    const { submit } = useHttp<Record<string, never>, TAgentPanelData>({});
    const { post, transform, processing } = useHttp<
        TCreateAgentRunPayload,
        TAgentRunData
    >({ agent_public_id: '', prompt: '' });
    const isRealtimeConnected = useRealtimeConnected();
    const [runs, setRuns] = useState<TAgentRunData[] | null>(null);
    const [agentStates, setAgentStates] = useState<TTaskAgentStateData[]>([]);
    const [agents, setAgents] = useState<TAgentData[] | null>(null);
    const [isLoadingAgents, setIsLoadingAgents] = useState(false);
    const hasActiveRun = runs?.some((run) => run.is_active) ?? false;

    const refetch = useCallback(async (): Promise<void> => {
        try {
            const response = await submit(
                agentRunsIndex({ task: taskPublicId }),
            );

            if (response) {
                setRuns(response.runs);
                setAgentStates(response.agent_states);
            }
        } catch {
            toast.error('Could not load agent runs');
        }
    }, [submit, taskPublicId]);
    const refetchForRealtime = useThrottledCallback(
        () => void refetch(),
        REALTIME_REFETCH_WAIT_MS,
    );
    const { stopRun } = useStopAgentRun(refetch);
    const { startWork, startingAgentPublicId } = useStartAgentWork(
        taskPublicId,
        refetch,
    );

    const loadAgents = useCallback((): void => {
        if (agents !== null || isLoadingAgents) {
            return;
        }

        setIsLoadingAgents(true);
        submit(
            agentRunsIndex(
                { task: taskPublicId },
                { query: { with_agents: 1 } },
            ),
        )
            .then((response) => setAgents(response?.agents ?? []))
            .catch(() => toast.error('Could not load your agents'))
            .finally(() => setIsLoadingAgents(false));
    }, [agents, isLoadingAgents, submit, taskPublicId]);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => {
            void refetch();
        }, 0);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [refetch]);

    // Runs change across the whole stack; only this task's ones matter.
    useEffect(
        () =>
            onWorkspaceChange('agent_run', (payload) => {
                if (isChangeAbout(payload, taskPublicId)) {
                    refetchForRealtime();
                }
            }),
        [refetchForRealtime, taskPublicId],
    );

    usePollWhile(refetch, hasActiveRun && !isRealtimeConnected);

    const startRun = useCallback(
        async (payload: TCreateAgentRunPayload): Promise<boolean> => {
            transform(() => payload);

            try {
                await post(storeAgentRun.url({ task: taskPublicId }));
                toast.success('The agent is on it');
                await refetch();

                return true;
            } catch {
                toast.error('Could not start the agent');

                return false;
            }
        },
        [post, refetch, taskPublicId, transform],
    );

    return useMemo(
        () => ({
            runs: runs ?? [],
            agentStates,
            agents,
            totalCostUsd: (runs ?? []).reduce(
                (total, run) => total + (run.cost_usd ?? 0),
                0,
            ),
            isLoading: runs === null,
            isStarting: processing,
            loadAgents,
            startRun,
            stopRun,
            startWork,
            startingWorkFor: startingAgentPublicId,
        }),
        [
            agentStates,
            agents,
            loadAgents,
            processing,
            runs,
            startRun,
            startWork,
            startingAgentPublicId,
            stopRun,
        ],
    );
}
