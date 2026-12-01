import { useSyncExternalStore } from 'react';

function subscribeNever(): () => void {
    return () => undefined;
}

/** False while rendering on the server or hydrating, true in the browser. */
export function useIsClient(): boolean {
    return useSyncExternalStore(
        subscribeNever,
        () => true,
        () => false,
    );
}
