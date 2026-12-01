import { createContext, useContext } from 'react';
import type { IUseTaskFilesReturn } from '@/hooks/use-task-files';

/** What the open task's screens do with its files; it stays the same while the files change. */
export interface ITaskFilesActions {
    openFile(filePublicId: string): void;
    /** Shows a file this tab just uploaded or changed. */
    put: IUseTaskFilesReturn['put'];
    attachToComment: IUseTaskFilesReturn['attachToComment'];
}

/** The task's files, read only by the components that show them. */
export const TaskFilesContext = createContext<IUseTaskFilesReturn | null>(null);

/** Actions on the task's files, for components that must not re-render when they change. */
export const TaskFilesActionsContext = createContext<ITaskFilesActions | null>(
    null,
);

/** The open task's files; null outside a task sheet, where comments show none. */
export function useTaskFilesContext(): IUseTaskFilesReturn | null {
    return useContext(TaskFilesContext);
}

/** What can be done with the open task's files; null outside a task sheet. */
export function useTaskFilesActions(): ITaskFilesActions | null {
    return useContext(TaskFilesActionsContext);
}
