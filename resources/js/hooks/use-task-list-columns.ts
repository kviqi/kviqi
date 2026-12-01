import { useCallback, useSyncExternalStore } from 'react';
import {
    isTaskListColumnKey,
    TASK_LIST_COLUMNS_STORAGE_KEY,
    TASK_LIST_COLUMN_KEYS,
} from '@/components/containers/task-list-columns';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';

const listeners = new Set<() => void>();
let visibleColumns: TTaskListColumnKey[] = readStoredColumns();

function readStoredColumns(): TTaskListColumnKey[] {
    if (typeof window === 'undefined') {
        return [];
    }

    const stored = localStorage.getItem(TASK_LIST_COLUMNS_STORAGE_KEY);

    if (!stored) {
        return [];
    }

    try {
        const parsed: unknown = JSON.parse(stored);

        if (!Array.isArray(parsed)) {
            return [];
        }

        return parsed.filter((value): value is TTaskListColumnKey => {
            return typeof value === 'string' && isTaskListColumnKey(value);
        });
    } catch {
        return [];
    }
}

function sortColumns(columns: TTaskListColumnKey[]): TTaskListColumnKey[] {
    return TASK_LIST_COLUMN_KEYS.filter((columnKey) =>
        columns.includes(columnKey),
    );
}

function writeStoredColumns(columns: TTaskListColumnKey[]): void {
    visibleColumns = sortColumns(columns);
    localStorage.setItem(
        TASK_LIST_COLUMNS_STORAGE_KEY,
        JSON.stringify(visibleColumns),
    );
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getSnapshot(): TTaskListColumnKey[] {
    return visibleColumns;
}

const NO_COLUMNS: TTaskListColumnKey[] = [];

/** The same array every time, so React doesn't treat it as a change on every render. */
function getServerSnapshot(): TTaskListColumnKey[] {
    return NO_COLUMNS;
}

export interface IUseTaskListColumnsReturn {
    visibleColumns: TTaskListColumnKey[];
    isColumnVisible(columnKey: TTaskListColumnKey): boolean;
    setColumnVisible(columnKey: TTaskListColumnKey, visible: boolean): void;
}

export function useTaskListColumns(): IUseTaskListColumnsReturn {
    const columns = useSyncExternalStore(
        subscribe,
        getSnapshot,
        getServerSnapshot,
    );

    const isColumnVisible = useCallback(
        (columnKey: TTaskListColumnKey): boolean => columns.includes(columnKey),
        [columns],
    );

    const setColumnVisible = useCallback(
        (columnKey: TTaskListColumnKey, visible: boolean): void => {
            const nextColumns = visible
                ? [...new Set([...visibleColumns, columnKey])]
                : visibleColumns.filter((column) => column !== columnKey);

            writeStoredColumns(nextColumns);
        },
        [],
    );

    return {
        visibleColumns: columns,
        isColumnVisible,
        setColumnVisible,
    };
}
