import InputError from '@/components/input-error';
import { TodoLinkedCard } from '@/components/todos/todo-linked-card';
import { TodoWhenFields } from '@/components/todos/todo-when-fields';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';

export type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoFormFieldsProps {
    todo: TTodoData | null;
    taskPublicId: string | null;
    defaultTitle: string;
    processing: boolean;
    errors: Record<string, string>;
    onCancel(): void;
    submitLabel: string;
}

/**
 * The todo editor's body: what it is on the left (a large title, notes and
 * what it links to), when it is on the right, and the buttons along the
 * bottom. Ctrl or Cmd with Enter saves.
 */
export function TodoFormFields({
    todo,
    taskPublicId,
    defaultTitle,
    processing,
    errors,
    onCancel,
    submitLabel,
}: ITodoFormFieldsProps) {
    const linkedTaskId = todo?.task?.public_id ?? taskPublicId;

    return (
        <>
            {linkedTaskId ? (
                <input
                    type="hidden"
                    name="task_public_id"
                    value={linkedTaskId}
                />
            ) : null}

            <div className="flex flex-col md:flex-row">
                <div className="flex min-w-0 flex-1 flex-col gap-5 px-6 pt-2 pb-6">
                    <div className="flex flex-col gap-1">
                        <Label htmlFor="todo-title" className="sr-only">
                            Title
                        </Label>
                        <Textarea
                            id="todo-title"
                            name="title"
                            rows={2}
                            required={!taskPublicId}
                            autoFocus
                            defaultValue={todo?.title ?? defaultTitle}
                            placeholder="What should you do next?"
                            onKeyDown={(event) => {
                                if (
                                    event.key === 'Enter' &&
                                    !event.nativeEvent.isComposing
                                ) {
                                    event.preventDefault();
                                    event.currentTarget.form?.requestSubmit();
                                }
                            }}
                            className="min-h-0 resize-none border-0 px-0 text-2xl leading-tight font-semibold shadow-none focus-visible:ring-0 md:text-2xl"
                        />
                        <InputError message={errors.title} />
                    </div>

                    <div className="flex flex-1 flex-col gap-2">
                        <Label
                            htmlFor="todo-description"
                            className="text-[13px] font-semibold"
                        >
                            Notes
                        </Label>
                        <Textarea
                            id="todo-description"
                            name="description"
                            rows={6}
                            defaultValue={todo?.description ?? ''}
                            placeholder="Add details, a checklist, links…"
                            className="min-h-40 flex-1 rounded-xl bg-muted/30 px-3.5 py-3 leading-relaxed"
                        />
                        <InputError message={errors.description} />
                    </div>

                    {todo ? <TodoLinkedCard todo={todo} /> : null}
                    <InputError message={errors.task_public_id} />
                </div>

                <div className="flex flex-col gap-5 border-t bg-muted/40 px-6 py-5 md:w-[300px] md:shrink-0 md:border-t-0 md:border-l">
                    <TodoWhenFields todo={todo} errors={errors} />
                </div>
            </div>

            <div className="flex items-center gap-2.5 border-t px-6 py-3.5">
                <span className="hidden items-center gap-1.5 text-xs text-muted-foreground sm:flex">
                    <kbd className="rounded-[5px] border border-b-2 bg-background px-1.5 font-sans text-[11px]">
                        Ctrl
                    </kbd>
                    <kbd className="rounded-[5px] border border-b-2 bg-background px-1.5 font-sans text-[11px]">
                        Enter
                    </kbd>
                    to save
                </span>
                <Button
                    type="button"
                    variant="outline"
                    onClick={onCancel}
                    disabled={processing}
                    className="ml-auto"
                >
                    Cancel
                </Button>
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {submitLabel}
                </Button>
            </div>
        </>
    );
}
