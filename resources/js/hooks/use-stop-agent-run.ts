import { useHttp } from '@inertiajs/react';
import { useCallback } from 'react';
import { toast } from 'sonner';
import { cancel as cancelRoute } from '@/routes/agent-runs';

export interface IUseStopAgentRunReturn {
    isStopping: boolean;
    stopRun(runPublicId: string): Promise<void>;
}

/**
 * Stops an agent's run, then calls `onStopped` to reload what shows it. The
 * stop's broadcast skips this tab (it goes to others), so the caller reloads.
 */
export function useStopAgentRun(
    onStopped: () => void | Promise<void>,
): IUseStopAgentRunReturn {
    const { post, processing } = useHttp<
        Record<string, never>,
        App.Actions.AgentRun.Data.AgentRunData
    >({});

    const stopRun = useCallback(
        async (runPublicId: string): Promise<void> => {
            try {
                await post(cancelRoute.url({ run: runPublicId }));
            } catch {
                toast.error('Could not stop the run');

                return;
            }

            toast.success('Run stopped');
            await onStopped();
        },
        [onStopped, post],
    );

    return { isStopping: processing, stopRun };
}
