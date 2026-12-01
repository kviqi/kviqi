import { useSyncExternalStore } from 'react';
import { isRealtimeConnected, onRealtimeConnectionChange } from '@/lib/echo';

function getServerSnapshot(): boolean {
    return false;
}

/**
 * Whether broadcast changes arrive over Reverb right now. Without it, pages
 * poll for what they would otherwise be told.
 */
export function useRealtimeConnected(): boolean {
    return useSyncExternalStore(
        onRealtimeConnectionChange,
        isRealtimeConnected,
        getServerSnapshot,
    );
}
