import { useSyncExternalStore } from 'react';

const MOBILE_BREAKPOINT = 768;

/**
 * Whether a media query matches, kept in step as the window changes.
 * `serverValue` is what it says while rendering on the server.
 */
export function useMediaQuery(query: string, serverValue = false): boolean {
    return useSyncExternalStore(
        (callback) => {
            const list = window.matchMedia(query);
            list.addEventListener('change', callback);

            return () => list.removeEventListener('change', callback);
        },
        () => window.matchMedia(query).matches,
        () => serverValue,
    );
}

export function useIsMobile(): boolean {
    return useMediaQuery(`(max-width: ${MOBILE_BREAKPOINT - 1}px)`);
}
