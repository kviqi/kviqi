import { createContext, useContext } from 'react';
import type { IUseFileUploadsReturn } from '@/hooks/use-file-uploads';
import type { IUseTaskFilesReturn } from '@/hooks/use-task-files';

/** The open task's files together with any uploads in progress. */
export interface ITaskFilesContext extends IUseTaskFilesReturn {
    uploads: IUseFileUploadsReturn;
}

/** What the open task's screens do with its files; it stays the same while the files change. */
export interface ITaskFilesActions {
    openFile(filePublicId: string): void;
    /** Shows a file this tab just uploaded or changed. */
    put: IUseTaskFilesReturn['put'];
    attachToComment: IUseTaskFilesReturn['attachToComment'];
    /** Uploads pasted screenshots onto the task with toast feedback. */
    uploadPastedImages(files: File[]): void;
}

/** The task's files, read only by the components that show them. */
export const TaskFilesContext = createContext<ITaskFilesContext | null>(null);

/** Actions on the task's files, for components that must not re-render when they change. */
export const TaskFilesActionsContext = createContext<ITaskFilesActions | null>(
    null,
);

/** The open task's files; null outside a task sheet, where comments show none. */
export function useTaskFilesContext(): ITaskFilesContext | null {
    return useContext(TaskFilesContext);
}

/** What can be done with the open task's files; null outside a task sheet. */
export function useTaskFilesActions(): ITaskFilesActions | null {
    return useContext(TaskFilesActionsContext);
}
