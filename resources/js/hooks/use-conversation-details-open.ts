import { useSyncExternalStore } from 'react';

const DETAILS_OPEN_STORAGE_KEY = 'conversation_details_open';

const listeners = new Set<() => void>();
let isOpen = readStoredOpen();

function readStoredOpen(): boolean {
    if (typeof window === 'undefined') {
        return true;
    }

    try {
        return localStorage.getItem(DETAILS_OPEN_STORAGE_KEY) !== '0';
    } catch {
        return true;
    }
}

function writeStoredOpen(open: boolean): void {
    isOpen = open;

    try {
        localStorage.setItem(DETAILS_OPEN_STORAGE_KEY, open ? '1' : '0');
    } catch {
        // Storage can be blocked; the choice then lasts until the page reloads.
    }

    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getSnapshot(): boolean {
    return isOpen;
}

function getServerSnapshot(): boolean {
    return true;
}

export interface IUseConversationDetailsOpenReturn {
    isDetailsOpen: boolean;
    setDetailsOpen(open: boolean): void;
}

/**
 * Whether the conversation details panel is open, remembered in this browser.
 */
export function useConversationDetailsOpen(): IUseConversationDetailsOpenReturn {
    const isDetailsOpen = useSyncExternalStore(
        subscribe,
        getSnapshot,
        getServerSnapshot,
    );

    return { isDetailsOpen, setDetailsOpen: writeStoredOpen };
}
