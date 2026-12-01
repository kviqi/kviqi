import { Form } from '@inertiajs/react';
import { toast } from 'sonner';
import { TodoFormFields } from '@/components/todos/todo-form-fields';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { store as storeCommentTodo } from '@/routes/comments/todo';
import { store as storeTodo, update as updateTodo } from '@/routes/todos';

export type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoFormModalProps {
    open: boolean;
    todo?: TTodoData | null;
    taskPublicId?: string | null;
    commentPublicId?: string | null;
    defaultTitle?: string;
    onOpenChange(open: boolean): void;
    onSuccess?(): void;
}

export function TodoFormModal({
    open,
    todo = null,
    taskPublicId = null,
    commentPublicId = null,
    defaultTitle = '',
    onOpenChange,
    onSuccess,
}: ITodoFormModalProps) {
    const isEdit = todo !== null;
    const isFromComment = commentPublicId !== null;
    const formKey = [
        isEdit ? todo.public_id : 'create',
        taskPublicId ?? '',
        commentPublicId ?? '',
        defaultTitle,
        open ? 'open' : 'closed',
    ].join(':');

    const title = isEdit
        ? 'Edit todo'
        : isFromComment
          ? 'Add comment to my todos'
          : taskPublicId
            ? 'Add to my todos'
            : 'Add todo';
    const description = isEdit
        ? 'Only you see your todos.'
        : isFromComment
          ? 'Create a personal todo linked to this comment.'
          : taskPublicId
            ? 'Create a personal todo linked to this task.'
            : 'A todo of your own, on your For you page.';

    const formProps = isEdit
        ? updateTodo.form(todo.public_id)
        : isFromComment
          ? storeCommentTodo.form(commentPublicId)
          : storeTodo.form();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 px-0 pt-5 pb-0 sm:max-w-[880px]">
                <DialogHeader className="px-6">
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                {open ? (
                    <Form
                        key={formKey}
                        {...formProps}
                        disableWhileProcessing
                        options={{ preserveScroll: true }}
                        onSuccess={() => {
                            toast.success(
                                isEdit ? 'Todo updated' : 'Todo created',
                            );
                            onOpenChange(false);
                            onSuccess?.();
                        }}
                        onError={(errors) => {
                            const message =
                                errors.task_public_id ??
                                errors.task_comment_id ??
                                errors.title;
                            const text = Array.isArray(message)
                                ? message[0]
                                : typeof message === 'string'
                                  ? message
                                  : null;

                            if (text) {
                                toast.error(text);
                            }
                        }}
                        onKeyDown={(event) => {
                            if (
                                event.key === 'Enter' &&
                                (event.ctrlKey || event.metaKey)
                            ) {
                                event.preventDefault();
                                event.currentTarget.requestSubmit();
                            }
                        }}
                    >
                        {({ processing, errors }) => (
                            <TodoFormFields
                                todo={todo}
                                taskPublicId={
                                    isFromComment ? null : taskPublicId
                                }
                                defaultTitle={defaultTitle}
                                processing={processing}
                                errors={errors}
                                onCancel={() => onOpenChange(false)}
                                submitLabel={isEdit ? 'Save' : 'Add todo'}
                            />
                        )}
                    </Form>
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
