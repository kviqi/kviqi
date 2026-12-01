import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { reloadNextTodo } from '@/lib/reload-next-todo';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';

export interface ITaskCommentDialogsProps {
    deleteTarget: TTaskCommentData | null;
    todoTarget: TTaskCommentData | null;
    isDeleting: boolean;
    onDeleteTargetChange(comment: TTaskCommentData | null): void;
    onTodoTargetChange(comment: TTaskCommentData | null): void;
    onConfirmDelete(): void;
}

/** Asks before a comment is deleted, and makes a todo from one. */
export function TaskCommentDialogs({
    deleteTarget,
    todoTarget,
    isDeleting,
    onDeleteTargetChange,
    onTodoTargetChange,
    onConfirmDelete,
}: ITaskCommentDialogsProps) {
    return (
        <>
            <ConfirmDestructiveDialog
                open={deleteTarget !== null}
                title="Delete this comment?"
                description={`It is removed for everyone on this task${
                    deleteTarget?.replies.length
                        ? ', and its replies are hidden from the thread'
                        : ''
                }. This cannot be undone.`}
                confirmLabel="Delete comment"
                isProcessing={isDeleting}
                onOpenChange={(open) => {
                    if (!open) {
                        onDeleteTargetChange(null);
                    }
                }}
                onConfirm={onConfirmDelete}
            />

            <TodoFormModal
                open={todoTarget !== null}
                commentPublicId={todoTarget?.public_id ?? null}
                defaultTitle={todoTarget?.body ?? ''}
                onOpenChange={(open) => {
                    if (!open) {
                        onTodoTargetChange(null);
                    }
                }}
                onSuccess={() => {
                    onTodoTargetChange(null);
                    reloadNextTodo();
                }}
            />
        </>
    );
}
