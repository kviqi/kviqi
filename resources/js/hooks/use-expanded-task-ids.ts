import { useCallback, useSyncExternalStore } from 'react';

export const EXPANDED_TASK_IDS_STORAGE_KEY =
    'container-task-list-expanded-tasks';

const listeners = new Set<() => void>();
let expandedTaskIds = readStoredExpandedTaskIds();

function readStoredExpandedTaskIds(): Set<string> {
    if (typeof window === 'undefined') {
        return new Set();
    }

    const stored = localStorage.getItem(EXPANDED_TASK_IDS_STORAGE_KEY);

    if (!stored) {
        return new Set();
    }

    try {
        const parsed: unknown = JSON.parse(stored);

        if (!Array.isArray(parsed)) {
            return new Set();
        }

        return new Set(
            parsed.filter(
                (value): value is string => typeof value === 'string',
            ),
        );
    } catch {
        return new Set();
    }
}

function writeStoredExpandedTaskIds(nextIds: Set<string>): void {
    expandedTaskIds = new Set(nextIds);
    localStorage.setItem(
        EXPANDED_TASK_IDS_STORAGE_KEY,
        JSON.stringify([...expandedTaskIds]),
    );
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getSnapshot(): Set<string> {
    return expandedTaskIds;
}

function getServerSnapshot(): Set<string> {
    return new Set();
}

export interface IUseExpandedTaskIdsReturn {
    isExpanded(taskPublicId: string): boolean;
    toggleExpanded(taskPublicId: string): void;
}

export function useExpandedTaskIds(): IUseExpandedTaskIdsReturn {
    const expanded = useSyncExternalStore(
        subscribe,
        getSnapshot,
        getServerSnapshot,
    );

    const isExpanded = useCallback(
        (taskPublicId: string): boolean => expanded.has(taskPublicId),
        [expanded],
    );

    const toggleExpanded = useCallback((taskPublicId: string): void => {
        const nextIds = new Set(expandedTaskIds);

        if (nextIds.has(taskPublicId)) {
            nextIds.delete(taskPublicId);
        } else {
            nextIds.add(taskPublicId);
        }

        writeStoredExpandedTaskIds(nextIds);
    }, []);

    return {
        isExpanded,
        toggleExpanded,
    };
}
