import { usePage } from '@inertiajs/react';
import { ListTodo } from 'lucide-react';
import { useState } from 'react';
import { TodosSheet } from '@/components/todos/todos-sheet';
import { useEmptyTodoPhrase } from '@/hooks/use-empty-todo-phrase';
import { cn } from '@/lib/utils';

export interface INextTodoControlProps {
    /** `pill` is the bordered "Next" control at the top of Home. */
    variant?: 'header' | 'pill';
}

export function NextTodoControl({ variant = 'header' }: INextTodoControlProps) {
    const { next_todo: nextTodo } = usePage<{
        next_todo?: App.Actions.Todo.Data.NextTodoData | null;
    }>().props;
    const emptyPhrase = useEmptyTodoPhrase(nextTodo);
    const [sheetOpen, setSheetOpen] = useState(false);

    const linkedTaskLabel = nextTodo?.task
        ? nextTodo.task.title === nextTodo.title
            ? nextTodo.task.main_container.name
            : nextTodo.task.title
        : null;

    const ariaLabel = nextTodo
        ? linkedTaskLabel
            ? `Open todos: ${nextTodo.title}, linked to ${linkedTaskLabel}`
            : `Open todos: ${nextTodo.title}`
        : 'Open todos';

    return (
        <>
            <button
                type="button"
                onClick={() => setSheetOpen(true)}
                className={cn(
                    'flex items-center gap-2 text-left transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                    variant === 'pill'
                        ? 'min-h-11 max-w-[min(100%,24rem)] rounded-lg border border-border bg-muted/60 px-3 text-[13.5px] text-foreground/80 hover:bg-muted md:min-h-9'
                        : 'max-w-[min(100%,24rem)] rounded-md px-2 py-2 text-sm text-muted-foreground hover:bg-accent hover:text-accent-foreground max-md:size-11 max-md:justify-center max-md:p-0',
                )}
                aria-label={ariaLabel}
            >
                <ListTodo className="size-4 shrink-0" aria-hidden />
                {variant === 'pill' ? (
                    <span className="font-semibold text-foreground">Next</span>
                ) : null}
                <span
                    className={cn(
                        'min-w-0 flex-1 truncate',
                        // On phones the header shows only the icon.
                        variant === 'header' && 'max-md:hidden',
                    )}
                >
                    {nextTodo ? (
                        <>
                            <span className="text-foreground/80">
                                {nextTodo.title}
                            </span>
                            {linkedTaskLabel ? (
                                <span className="text-muted-foreground">
                                    {' '}
                                    · {linkedTaskLabel}
                                </span>
                            ) : null}
                        </>
                    ) : (
                        emptyPhrase
                    )}
                </span>
            </button>

            <TodosSheet open={sheetOpen} onOpenChange={setSheetOpen} />
        </>
    );
}
