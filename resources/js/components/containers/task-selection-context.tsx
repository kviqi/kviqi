import {
    createContext,
    useContext,
    useEffect,
    useLayoutEffect,
    useMemo,
    useState,
    useSyncExternalStore,
} from 'react';
import type { ReactNode } from 'react';
import { createTaskSelectionStore } from '@/components/containers/task-selection-store';
import type { ITaskSelectionStore } from '@/components/containers/task-selection-store';
import type {
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { isEditableFocused } from '@/lib/editable-focus';
import { buildTasksByStatus } from '@/lib/task-list-dnd';

export interface ITaskSelection extends Pick<
    ITaskSelectionStore,
    'toggle' | 'setSelected' | 'selectAll' | 'clear'
> {
    /** The selected tasks, in list order. */
    selectedTasks: TContainerTaskData[];
    /** How many tasks the list lets you select. */
    selectableCount: number;
    isSelected(taskPublicId: string): boolean;
}

/** One row's part: re-renders only when its box or "anything selected" changes. */
export interface ITaskRowSelectionState {
    isSelected: boolean;
    /** Something in the list is selected. */
    isSelecting: boolean;
    toggle: ITaskSelectionStore['toggle'];
}

const TaskSelectionContext = createContext<ITaskSelection | null>(null);
const TaskSelectionStoreContext = createContext<ITaskSelectionStore | null>(
    null,
);

export interface ITaskSelectionProviderProps {
    tasks: TContainerTaskData[];
    statuses: TStatusData[];
    children: ReactNode;
}

/** The list's selected tasks. Only parent tasks can be picked. */
export function TaskSelectionProvider({
    tasks,
    statuses,
    children,
}: ITaskSelectionProviderProps) {
    const [store] = useState(createTaskSelectionStore);
    const selectedIds = useSyncExternalStore(
        store.subscribe,
        store.getSelectedIds,
        store.getSelectedIds,
    );
    const orderedTasks = useMemo(() => {
        const byStatus = buildTasksByStatus(
            tasks,
            statuses.map((status) => status.key),
        );

        return Object.values(byStatus)
            .flat()
            .filter((task) => !task.is_subtask);
    }, [tasks, statuses]);

    useLayoutEffect(() => {
        store.setOrderedIds(orderedTasks.map((task) => task.public_id));
    }, [store, orderedTasks]);

    const value = useMemo<ITaskSelection>(
        () => ({
            selectedTasks: orderedTasks.filter((task) =>
                selectedIds.has(task.public_id),
            ),
            selectableCount: orderedTasks.length,
            isSelected: (id) => selectedIds.has(id),
            toggle: store.toggle,
            setSelected: store.setSelected,
            selectAll: store.selectAll,
            clear: store.clear,
        }),
        [store, orderedTasks, selectedIds],
    );

    const isSelecting = selectedIds.size > 0;

    useEffect(() => {
        if (!isSelecting) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent): void => {
            // Esc in a field or a menu is theirs, not the selection's.
            if (
                event.key === 'Escape' &&
                !event.defaultPrevented &&
                !isEditableFocused()
            ) {
                store.clear();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [isSelecting, store]);

    return (
        <TaskSelectionStoreContext.Provider value={store}>
            <TaskSelectionContext.Provider value={value}>
                {children}
            </TaskSelectionContext.Provider>
        </TaskSelectionStoreContext.Provider>
    );
}

/** The list's selection; throws outside a `TaskSelectionProvider`. */
export function useTaskSelection(): ITaskSelection {
    const value = useContext(TaskSelectionContext);

    if (value === null) {
        throw new Error(
            'useTaskSelection must be used in a TaskSelectionProvider',
        );
    }

    return value;
}

/** The list's selection, or null where tasks can't be selected. */
export function useOptionalTaskSelection(): ITaskSelection | null {
    return useContext(TaskSelectionContext);
}

const subscribeToNothing = (): (() => void) => () => {};

/**
 * One task's part in the list's selection, or null where tasks can't be
 * selected. Unlike `useTaskSelection`, the row re-renders only when its own
 * box changes or the list starts or stops selecting.
 */
export function useTaskRowSelectionState(
    taskPublicId: string,
): ITaskRowSelectionState | null {
    const store = useContext(TaskSelectionStoreContext);
    const subscribe = store?.subscribe ?? subscribeToNothing;
    const isSelectedNow = (): boolean =>
        store?.getSelectedIds().has(taskPublicId) ?? false;
    const isSelectingNow = (): boolean =>
        (store?.getSelectedIds().size ?? 0) > 0;
    const isSelected = useSyncExternalStore(
        subscribe,
        isSelectedNow,
        isSelectedNow,
    );
    const isSelecting = useSyncExternalStore(
        subscribe,
        isSelectingNow,
        isSelectingNow,
    );

    return store ? { isSelected, isSelecting, toggle: store.toggle } : null;
}
