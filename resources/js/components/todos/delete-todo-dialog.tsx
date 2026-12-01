import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { destroy as destroyTodo } from '@/routes/todos';

export type TTodoData = App.Actions.Todo.Data.TodoData;

export interface IDeleteTodoDialogProps {
    todo: TTodoData | null;
    open: boolean;
    onOpenChange(open: boolean): void;
    onSuccess?(): void;
}

export function DeleteTodoDialog({
    todo,
    open,
    onOpenChange,
    onSuccess,
}: IDeleteTodoDialogProps) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!todo) {
            return;
        }

        setIsDeleting(true);

        router.delete(destroyTodo.url(todo.public_id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Todo deleted');
                onOpenChange(false);
                onSuccess?.();
            },
            onError: () => toast.error('Could not delete todo'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <ConfirmDestructiveDialog
            open={open}
            title="Delete this todo?"
            description={
                <>
                    {todo ? (
                        <span className="font-medium text-foreground">
                            {todo.title}
                        </span>
                    ) : (
                        'It'
                    )}{' '}
                    is removed from your list. This cannot be undone.
                </>
            }
            confirmLabel="Delete todo"
            isProcessing={isDeleting}
            onOpenChange={onOpenChange}
            onConfirm={handleDelete}
        />
    );
}
