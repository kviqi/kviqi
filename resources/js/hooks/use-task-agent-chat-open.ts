import { useSyncExternalStore } from 'react';
import { useIsMobile } from '@/hooks/use-mobile';

const CHAT_PANEL_OPEN_STORAGE_KEY = 'task_agent_chat_open';

const listeners = new Set<() => void>();
let isStoredOpen = readStoredOpen();
/** On phones the panel fills the screen, so it starts closed on every load. */
let isPhoneOpen = false;

function readStoredOpen(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    try {
        return localStorage.getItem(CHAT_PANEL_OPEN_STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function notify(): void {
    listeners.forEach((listener) => listener());
}

function writeStoredOpen(open: boolean): void {
    isStoredOpen = open;

    try {
        localStorage.setItem(CHAT_PANEL_OPEN_STORAGE_KEY, open ? '1' : '0');
    } catch {
        // Storage can be blocked; the choice then lasts until the page reloads.
    }

    notify();
}

function writePhoneOpen(open: boolean): void {
    isPhoneOpen = open;
    notify();
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getStoredSnapshot(): boolean {
    return isStoredOpen;
}

function getPhoneSnapshot(): boolean {
    return isPhoneOpen;
}

function getServerSnapshot(): boolean {
    return false;
}

export interface IUseTaskAgentChatOpenReturn {
    isOpen: boolean;
    setOpen(open: boolean): void;
}

/**
 * Whether the agent chat panel beside task lists is open. On wider screens
 * it is remembered in this browser, for every container alike; on phones,
 * where it fills the screen, it starts closed and lasts until the next load.
 */
export function useTaskAgentChatOpen(): IUseTaskAgentChatOpenReturn {
    const isMobile = useIsMobile();
    const storedOpen = useSyncExternalStore(
        subscribe,
        getStoredSnapshot,
        getServerSnapshot,
    );
    const phoneOpen = useSyncExternalStore(
        subscribe,
        getPhoneSnapshot,
        getServerSnapshot,
    );

    return {
        isOpen: isMobile ? phoneOpen : storedOpen,
        setOpen: isMobile ? writePhoneOpen : writeStoredOpen,
    };
}
