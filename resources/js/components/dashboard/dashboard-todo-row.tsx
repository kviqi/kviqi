import { TodoCheckButton } from '@/components/todos/todo-check-button';
import { TodoLinkChip } from '@/components/todos/todo-link-chip';
import { TodoWhen } from '@/components/todos/todo-when';

type TTodoData = App.Actions.Todo.Data.TodoData;

export interface IDashboardTodoRowProps {
    todo: TTodoData;
    now: Date | null;
    isBusy: boolean;
    onToggle(todo: TTodoData): void;
}

/** A todo on Home: checkbox, title, what it links to, and when it is due. */
export function DashboardTodoRow({
    todo,
    now,
    isBusy,
    onToggle,
}: IDashboardTodoRowProps) {
    return (
        <li className="flex min-h-10 items-center gap-2.5 border-b border-border/70 last:border-b-0">
            <TodoCheckButton
                title={todo.title}
                isCompleted={todo.is_completed}
                isBusy={isBusy}
                onToggle={() => onToggle(todo)}
            />
            <span className="flex min-w-0 flex-1 flex-col gap-0.5 py-1.5">
                <span className="truncate text-[14.5px]">{todo.title}</span>
                <TodoLinkChip todo={todo} variant="quiet" />
            </span>
            <span className="shrink-0 text-[12.5px] whitespace-nowrap text-muted-foreground">
                <TodoWhen todo={todo} now={now} isCompact />
            </span>
        </li>
    );
}
