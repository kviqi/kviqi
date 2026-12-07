import { useCallback, useSyncExternalStore } from 'react';

/** The chat panel's width beside the list; people can drag it in between. */
export const TASK_AGENT_CHAT_DEFAULT_WIDTH_PX = 480;
export const TASK_AGENT_CHAT_MIN_WIDTH_PX = 360;
export const TASK_AGENT_CHAT_MAX_WIDTH_PX = 720;

const CHAT_PANEL_WIDTH_STORAGE_KEY = 'task_agent_chat_width';

const listeners = new Set<() => void>();
let preferredWidth = readStoredWidth();

function clampWidth(width: number): number {
    return Math.round(
        Math.min(
            Math.max(width, TASK_AGENT_CHAT_MIN_WIDTH_PX),
            TASK_AGENT_CHAT_MAX_WIDTH_PX,
        ),
    );
}

function readStoredWidth(): number {
    if (typeof window === 'undefined') {
        return TASK_AGENT_CHAT_DEFAULT_WIDTH_PX;
    }

    try {
        const stored = localStorage.getItem(CHAT_PANEL_WIDTH_STORAGE_KEY);

        return stored === null || !Number.isFinite(Number(stored))
            ? TASK_AGENT_CHAT_DEFAULT_WIDTH_PX
            : clampWidth(Number(stored));
    } catch {
        return TASK_AGENT_CHAT_DEFAULT_WIDTH_PX;
    }
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getSnapshot(): number {
    return preferredWidth;
}

function getServerSnapshot(): number {
    return TASK_AGENT_CHAT_DEFAULT_WIDTH_PX;
}

function rememberWidth(nextWidth: number, persist: boolean): void {
    preferredWidth = clampWidth(nextWidth);

    if (persist) {
        try {
            localStorage.setItem(
                CHAT_PANEL_WIDTH_STORAGE_KEY,
                String(preferredWidth),
            );
        } catch {
            // Storage can be blocked; the width then lasts until the page reloads.
        }
    }

    listeners.forEach((listener) => listener());
}

export interface IUseTaskAgentChatWidthReturn {
    width: number;
    /** Sets the width and remembers it in this browser. */
    setWidth(width: number): void;
    /** Sets the width while dragging, without remembering it yet. */
    previewWidth(width: number): void;
}

/**
 * The chat panel's width beside a task list, from 360 to 720 pixels,
 * remembered in this browser.
 */
export function useTaskAgentChatWidth(): IUseTaskAgentChatWidthReturn {
    const width = useSyncExternalStore(
        subscribe,
        getSnapshot,
        getServerSnapshot,
    );
    const setWidth = useCallback((nextWidth: number): void => {
        rememberWidth(nextWidth, true);
    }, []);
    const previewWidth = useCallback((nextWidth: number): void => {
        rememberWidth(nextWidth, false);
    }, []);

    return { width, setWidth, previewWidth };
}
