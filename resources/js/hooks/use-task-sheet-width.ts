import { useCallback, useSyncExternalStore } from 'react';
import {
    TASK_SHEET_DEFAULT_WIDTH_PX,
    TASK_SHEET_MAX_WIDTH_PX,
    TASK_SHEET_MIN_WIDTH_PX,
} from '@/components/containers/task-detail-panel.constants';

const TASK_SHEET_WIDTH_STORAGE_KEY = 'task_sheet_width';

const listeners = new Set<() => void>();
let preferredWidth = readStoredWidth();

function clampTaskSheetWidth(width: number): number {
    const viewportMax =
        typeof window === 'undefined'
            ? TASK_SHEET_MAX_WIDTH_PX
            : Math.min(
                  TASK_SHEET_MAX_WIDTH_PX,
                  Math.floor(window.innerWidth * 0.98),
              );
    const min = Math.min(TASK_SHEET_MIN_WIDTH_PX, viewportMax);

    return Math.round(Math.min(Math.max(width, min), viewportMax));
}

function readStoredWidth(): number {
    if (typeof window === 'undefined') {
        return TASK_SHEET_DEFAULT_WIDTH_PX;
    }

    const stored = Number(localStorage.getItem(TASK_SHEET_WIDTH_STORAGE_KEY));

    if (!Number.isFinite(stored)) {
        return TASK_SHEET_DEFAULT_WIDTH_PX;
    }

    return stored;
}

function notify(): void {
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    if (listeners.size === 1) {
        window.addEventListener('resize', notify);
    }

    return () => {
        listeners.delete(listener);

        if (listeners.size === 0) {
            window.removeEventListener('resize', notify);
        }
    };
}

function getSnapshot(): number {
    return clampTaskSheetWidth(preferredWidth);
}

function getServerSnapshot(): number {
    return TASK_SHEET_DEFAULT_WIDTH_PX;
}

function rememberWidth(nextWidth: number, persist: boolean): void {
    preferredWidth = clampTaskSheetWidth(nextWidth);

    if (persist && typeof window !== 'undefined') {
        localStorage.setItem(
            TASK_SHEET_WIDTH_STORAGE_KEY,
            String(preferredWidth),
        );
    }

    notify();
}

export function useTaskSheetWidth(): {
    width: number;
    setWidth(width: number): void;
    previewWidth(width: number): void;
} {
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
