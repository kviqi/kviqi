import { createContext, useContext } from 'react';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';

export interface ITaskListContextValue {
    container: TContainerData;
    visibleColumns: TTaskListColumnKey[];
    onOpenTask(task: TContainerTaskData): void;
    isTaskExpanded(taskPublicId: string): boolean;
    onToggleTaskExpanded(taskPublicId: string): void;
    isSortingDisabled: boolean;
    canAddTasks: boolean;
    draft: ITaskDraftControl;
}

const TaskListContext = createContext<ITaskListContextValue | null>(null);

export const TaskListProvider = TaskListContext.Provider;

/** What every status section and row of the task list shares. */
export function useTaskListContext(): ITaskListContextValue {
    const value = useContext(TaskListContext);

    if (value === null) {
        throw new Error(
            'useTaskListContext must be used in a TaskListProvider',
        );
    }

    return value;
}
