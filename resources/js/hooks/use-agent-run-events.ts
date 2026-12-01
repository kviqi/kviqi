import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { usePollWhile } from '@/hooks/use-poll-while';
import { events as eventsRoute } from '@/routes/agent-runs';

export type TAgentRunEventData = App.Actions.AgentRun.Data.AgentRunEventData;

/**
 * Load a run's timeline, and keep it fresh while told to.
 */
export function useAgentRunEvents(
    runPublicId: string,
    shouldPoll: boolean,
): TAgentRunEventData[] {
    const { submit } = useHttp<Record<string, never>, TAgentRunEventData[]>({});
    const [events, setEvents] = useState<TAgentRunEventData[]>([]);

    const refetch = useCallback(async (): Promise<void> => {
        try {
            const response = await submit(eventsRoute({ run: runPublicId }));

            if (Array.isArray(response)) {
                setEvents(response);
            }
        } catch {
            // The next poll tries again, and the run's status still shows.
        }
    }, [runPublicId, submit]);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => {
            void refetch();
        }, 0);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [refetch, shouldPoll]);

    usePollWhile(refetch, shouldPoll);

    return events;
}
