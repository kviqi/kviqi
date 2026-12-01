import { useEffect } from 'react';

const POLL_INTERVAL_MS = 5000;

/**
 * Refetch on an interval while a condition holds. This keeps progress live on
 * servers without Reverb or a queue worker, at the pace a daemon reports.
 */
export function usePollWhile(
    refetch: () => Promise<void>,
    shouldPoll: boolean,
): void {
    useEffect(() => {
        if (!shouldPoll) {
            return;
        }

        const intervalId = window.setInterval(() => {
            void refetch();
        }, POLL_INTERVAL_MS);

        return () => {
            window.clearInterval(intervalId);
        };
    }, [refetch, shouldPoll]);
}
