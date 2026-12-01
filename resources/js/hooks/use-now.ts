import { useIsClient } from '@/hooks/use-is-client';

/**
 * The current time in the browser, or null while rendering on the server and
 * hydrating. Date helpers take it as `now`, so text that depends on the
 * browser's clock (Today, Overdue, days left) matches the server's first
 * render and fills in after hydration.
 */
export function useNow(): Date | null {
    return useIsClient() ? new Date() : null;
}
