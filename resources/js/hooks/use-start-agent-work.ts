import { useHttp } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { toast } from 'sonner';
import { startWork as startWorkRoute } from '@/routes/tasks/agent-runs';

type TStartAgentWorkData = App.Actions.AgentQuestion.Data.StartAgentWorkData;

export interface IUseStartAgentWorkReturn {
    /** The agent whose Start work is posting, if any. */
    startingAgentPublicId: string | null;
    startWork(agentPublicId: string, agentName: string): Promise<void>;
}

/**
 * Starts the work an agent planned on a task, then calls `onStarted` to
 * reload the panel. A refusal, such as while it still answers about its
 * plan, shows as a toast.
 */
export function useStartAgentWork(
    taskPublicId: string,
    onStarted: () => void | Promise<void>,
): IUseStartAgentWorkReturn {
    const { post, transform } = useHttp<
        TStartAgentWorkData,
        App.Actions.AgentRun.Data.AgentRunData
    >({ agent_public_id: '' });
    const [startingAgentPublicId, setStartingAgentPublicId] = useState<
        string | null
    >(null);

    const startWork = useCallback(
        async (agentPublicId: string, agentName: string): Promise<void> => {
            transform(() => ({ agent_public_id: agentPublicId }));
            setStartingAgentPublicId(agentPublicId);
            let refusal: string | undefined;

            try {
                await post(startWorkRoute.url({ task: taskPublicId }), {
                    onError: (errors) => {
                        refusal = errors.agent_public_id;
                    },
                });
            } catch {
                toast.error(refusal ?? `Could not start ${agentName}'s work`);
                setStartingAgentPublicId(null);

                return;
            }

            toast.success(`${agentName} is starting the work`);
            setStartingAgentPublicId(null);
            await onStarted();
        },
        [onStarted, post, taskPublicId, transform],
    );

    return { startingAgentPublicId, startWork };
}
