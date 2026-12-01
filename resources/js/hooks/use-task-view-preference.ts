import { useCallback, useSyncExternalStore } from 'react';

export const TASK_VIEW_PREFERENCE_STORAGE_KEY = 'task_view_preference';

export type TTaskViewPreference = 'sheet' | 'modal';

const listeners = new Set<() => void>();
let preference: TTaskViewPreference = readStoredPreference();

function isTaskViewPreference(value: unknown): value is TTaskViewPreference {
    return value === 'sheet' || value === 'modal';
}

function readStoredPreference(): TTaskViewPreference {
    if (typeof window === 'undefined') {
        return 'sheet';
    }

    const stored = localStorage.getItem(TASK_VIEW_PREFERENCE_STORAGE_KEY);

    return isTaskViewPreference(stored) ? stored : 'sheet';
}

function writeStoredPreference(nextPreference: TTaskViewPreference): void {
    preference = nextPreference;
    localStorage.setItem(TASK_VIEW_PREFERENCE_STORAGE_KEY, nextPreference);
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getSnapshot(): TTaskViewPreference {
    return preference;
}

function getServerSnapshot(): TTaskViewPreference {
    return 'sheet';
}

export interface IUseTaskViewPreferenceReturn {
    taskViewPreference: TTaskViewPreference;
    updateTaskViewPreference(preference: TTaskViewPreference): void;
}

export function useTaskViewPreference(): IUseTaskViewPreferenceReturn {
    const taskViewPreference = useSyncExternalStore(
        subscribe,
        getSnapshot,
        getServerSnapshot,
    );

    const updateTaskViewPreference = useCallback(
        (nextPreference: TTaskViewPreference): void => {
            writeStoredPreference(nextPreference);
        },
        [],
    );

    return {
        taskViewPreference,
        updateTaskViewPreference,
    };
}
