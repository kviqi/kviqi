import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { TaskMoveContainerDialog } from '@/components/containers/task-move-container-dialog';
import { TaskUnsavedChangesDialog } from '@/components/containers/task-unsaved-changes-dialog';
import type { TSidebarContainerData } from '@/components/containers/types';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { reloadNextTodo } from '@/lib/reload-next-todo';

export interface ITaskSheetFormDialogsProps {
    taskPublicId: string;
    taskTitle: string;
    isSubtask: boolean;
    formTitle: string;
    mainContainerPublicId: string;
    moveContainerOptions: TSidebarContainerData[];
    moveDialogOpen: boolean;
    unsavedDialogOpen: boolean;
    addToTodosOpen: boolean;
    deleteDialogOpen: boolean;
    isSaving: boolean;
    isMoving: boolean;
    isDeleting: boolean;
    canSave: boolean;
    onMoveDialogOpenChange(open: boolean): void;
    onUnsavedDialogOpenChange(open: boolean): void;
    onAddToTodosOpenChange(open: boolean): void;
    onDeleteDialogOpenChange(open: boolean): void;
    onMove(containerPublicId: string): void;
    onDelete(): void;
    onSave(): void;
    onDiscard(): void;
}

export function TaskSheetFormDialogs({
    taskPublicId,
    taskTitle,
    isSubtask,
    formTitle,
    mainContainerPublicId,
    moveContainerOptions,
    moveDialogOpen,
    unsavedDialogOpen,
    addToTodosOpen,
    deleteDialogOpen,
    isSaving,
    isMoving,
    isDeleting,
    canSave,
    onMoveDialogOpenChange,
    onUnsavedDialogOpenChange,
    onAddToTodosOpenChange,
    onDeleteDialogOpenChange,
    onMove,
    onDelete,
    onSave,
    onDiscard,
}: ITaskSheetFormDialogsProps) {
    return (
        <>
            <ConfirmDestructiveDialog
                open={deleteDialogOpen}
                onOpenChange={onDeleteDialogOpenChange}
                title={`Delete “${taskTitle}”?`}
                description={
                    isSubtask
                        ? 'The subtask is deleted, and any agent working on it stops. This cannot be undone.'
                        : 'The task and its subtasks are deleted, and any agents working on them stop. This cannot be undone.'
                }
                confirmLabel={isSubtask ? 'Delete subtask' : 'Delete task'}
                isProcessing={isDeleting}
                onConfirm={onDelete}
            />

            <TaskMoveContainerDialog
                open={moveDialogOpen}
                containers={moveContainerOptions}
                currentContainerPublicId={mainContainerPublicId}
                isMoving={isMoving}
                onOpenChange={onMoveDialogOpenChange}
                onSelect={(containerPublicId) => {
                    onMove(containerPublicId);
                    onMoveDialogOpenChange(false);
                }}
            />

            <TaskUnsavedChangesDialog
                open={unsavedDialogOpen}
                isSaving={isSaving}
                canSave={canSave}
                onOpenChange={onUnsavedDialogOpenChange}
                onSave={onSave}
                onDiscard={onDiscard}
            />

            <TodoFormModal
                open={addToTodosOpen}
                taskPublicId={taskPublicId}
                defaultTitle={formTitle || taskTitle}
                onOpenChange={onAddToTodosOpenChange}
                onSuccess={reloadNextTodo}
            />
        </>
    );
}
