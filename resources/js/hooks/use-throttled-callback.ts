import { useCallback, useEffect, useRef } from 'react';

/**
 * A stable function that calls `callback` at most once per `waitMs`: right
 * away on the first call, then once more at the end of the wait when more
 * calls came in meanwhile. A burst of realtime events costs two requests.
 */
export function useThrottledCallback(
    callback: () => void,
    waitMs: number,
): () => void {
    const callbackRef = useRef(callback);
    const timeoutRef = useRef<number | null>(null);
    const hasTrailingCallRef = useRef(false);

    useEffect(() => {
        callbackRef.current = callback;
    }, [callback]);

    useEffect(
        () => () => {
            if (timeoutRef.current !== null) {
                window.clearTimeout(timeoutRef.current);
            }
        },
        [],
    );

    return useCallback(() => {
        if (timeoutRef.current !== null) {
            hasTrailingCallRef.current = true;

            return;
        }

        callbackRef.current();

        const waitOut = (): void => {
            timeoutRef.current = window.setTimeout(() => {
                timeoutRef.current = null;

                if (hasTrailingCallRef.current) {
                    hasTrailingCallRef.current = false;
                    callbackRef.current();
                    waitOut();
                }
            }, waitMs);
        };

        waitOut();
    }, [waitMs]);
}
