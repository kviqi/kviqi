import type { ITaskSheetFormState } from '@/components/containers/build-task-update-payload';
import type {
    TContainerData,
    TContainerTaskData,
    TSidebarContainerData,
} from '@/components/containers/types';
import type { User } from '@/types';

export interface ITaskSheetFormProps {
    task: TContainerTaskData;
    container: TContainerData;
    moveContainerOptions: TSidebarContainerData[];
    currentUser: User | null;
    isSaving: boolean;
    isMoving: boolean;
    isPromoting: boolean;
    isDeleting: boolean;
    showBacklogPromotionActions: boolean;
    /** `initialForm` is the task state the edits started from. */
    onSave(form: ITaskSheetFormState, initialForm: ITaskSheetFormState): void;
    onMove(containerPublicId: string): void;
    onPromoteToSprint(target: App.Enums.PromoteBacklogTarget): void;
    /** Deletes the task, after the person confirmed it, and closes it. */
    onDelete(): void;
    onClose(): void;
    onRegisterCloseRequest?(handler: () => void): void;
    titleId?: string;
    descriptionId?: string;
    onOpenSubtask?(subtask: App.Actions.Task.Data.TaskData): void;
    subtasksRefreshToken?: number;
    /** Whether a nested subtask sheet or modal is currently open over this task. */
    isNestedOpen?: boolean;
}
