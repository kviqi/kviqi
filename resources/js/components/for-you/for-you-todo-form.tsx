import { Form } from '@inertiajs/react';
import { Check, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { TodoWhenFields } from '@/components/todos/todo-when-fields';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { reloadNextTodo } from '@/lib/reload-next-todo';
import { update as updateTodo } from '@/routes/todos';

type TTodoData = App.Actions.Todo.Data.TodoData;

export interface IForYouTodoFormProps {
    todo: TTodoData;
    isBusy: boolean;
    onToggle(): void;
    onDelete(): void;
}

/**
 * The open todo's own fields, edited in place beside what it came with, and
 * the buttons to save, finish or delete it.
 */
export function ForYouTodoForm({
    todo,
    isBusy,
    onToggle,
    onDelete,
}: IForYouTodoFormProps) {
    return (
        <Form
            key={`${todo.public_id}:${todo.updated_at}`}
            {...updateTodo.form(todo.public_id)}
            options={{ preserveScroll: true }}
            onSuccess={() => {
                toast.success('Todo saved');
                reloadNextTodo();
            }}
            onError={() => toast.error('Could not save the todo')}
            className="flex flex-1 flex-col"
        >
            {({ processing, errors }) => (
                <>
                    <div className="flex flex-col gap-5 border-t px-5 py-5">
                        <span className="text-[13px] font-semibold text-muted-foreground">
                            Your todo
                        </span>
                        {todo.task ? (
                            <input
                                type="hidden"
                                name="task_public_id"
                                value={todo.task.public_id}
                            />
                        ) : null}
                        <div className="flex flex-col gap-2">
                            <Label
                                htmlFor="for-you-todo-title"
                                className="text-[13px] font-semibold"
                            >
                                Title
                            </Label>
                            <Input
                                id="for-you-todo-title"
                                name="title"
                                required
                                defaultValue={todo.title}
                                className="h-10"
                            />
                            <InputError message={errors.title} />
                        </div>
                        <TodoWhenFields todo={todo} errors={errors} />
                        <div className="flex flex-col gap-2">
                            <Label
                                htmlFor="for-you-todo-notes"
                                className="text-[13px] font-semibold"
                            >
                                Notes
                            </Label>
                            <Textarea
                                id="for-you-todo-notes"
                                name="description"
                                rows={3}
                                defaultValue={todo.description ?? ''}
                                placeholder="Anything to remember about this…"
                            />
                            <InputError message={errors.description} />
                        </div>
                    </div>
                    <div className="sticky bottom-0 mt-auto flex items-center gap-2 border-t bg-background px-5 py-3">
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Save
                        </Button>
                        <Button
                            type="button"
                            onClick={onToggle}
                            disabled={isBusy}
                        >
                            <Check className="size-4" aria-hidden />
                            {todo.is_completed ? 'Reopen' : 'Mark done'}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Delete todo"
                            title="Delete todo"
                            onClick={onDelete}
                            className="ml-auto size-11 text-muted-foreground md:size-9"
                        >
                            <Trash2 className="size-4" aria-hidden />
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
