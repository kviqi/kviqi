import { TodoCheckButton } from '@/components/todos/todo-check-button';
import { TodoLinkChip } from '@/components/todos/todo-link-chip';
import { TodoRowActions } from '@/components/todos/todo-row-actions';
import type { ITodoRowActionHandlers } from '@/components/todos/todo-row-actions';
import { TodoWhen } from '@/components/todos/todo-when';
import { useNow } from '@/hooks/use-now';
import { cn } from '@/lib/utils';

export type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoRowProps {
    todo: TTodoData;
    isBusy?: boolean;
    actions: ITodoRowActionHandlers;
    onToggle(todo: TTodoData): void;
}

/**
 * One todo: a round checkbox, the title (opens it for editing), what it links
 * to, when it is due, and its actions on hover. Done ones are struck through.
 */
export function TodoRow({
    todo,
    isBusy = false,
    actions,
    onToggle,
}: ITodoRowProps) {
    const now = useNow();

    return (
        <li className="group flex min-h-[42px] items-center gap-3 rounded-[7px] px-2.5 transition-colors hover:bg-muted/60">
            <TodoCheckButton
                title={todo.title}
                isCompleted={todo.is_completed}
                isBusy={isBusy}
                onToggle={() => onToggle(todo)}
            />
            <div className="flex min-w-0 flex-1 flex-col items-start gap-0.5 py-1.5 sm:flex-row sm:items-center sm:gap-3">
                <button
                    type="button"
                    onClick={() => actions.onEdit(todo)}
                    disabled={isBusy}
                    className={cn(
                        'max-w-full truncate rounded-sm text-left text-[14.5px] font-medium focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none sm:max-w-[60%] sm:shrink-0',
                        todo.is_completed &&
                            'font-normal text-muted-foreground line-through',
                    )}
                >
                    {todo.title}
                </button>
                <TodoLinkChip todo={todo} />
                <span className="flex items-center gap-3 text-[13px] whitespace-nowrap text-muted-foreground sm:hidden">
                    <TodoWhen todo={todo} now={now} />
                </span>
            </div>
            <div className="flex shrink-0 items-center justify-end gap-3 text-[13px] whitespace-nowrap text-muted-foreground">
                <span className="hidden items-center gap-3 sm:flex">
                    <TodoWhen todo={todo} now={now} />
                </span>
                <TodoRowActions todo={todo} actions={actions} isBusy={isBusy} />
            </div>
        </li>
    );
}
