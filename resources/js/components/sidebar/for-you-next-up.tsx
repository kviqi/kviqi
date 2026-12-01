import { Link, usePage } from '@inertiajs/react';
import { show as showTodo } from '@/routes/todos';

type TNextTodoData = App.Actions.Todo.Data.NextTodoData;

/** The todo to do next, at the foot of the For you panel. */
export function ForYouNextUp() {
    const { next_todo: nextTodo } = usePage<{
        next_todo?: TNextTodoData | null;
    }>().props;

    if (!nextTodo) {
        return null;
    }

    return (
        <Link
            href={showTodo(nextTodo.public_id)}
            className="m-2.5 flex flex-col gap-1 rounded-xl border border-sidebar-border bg-sidebar-control px-3 py-2.5 transition-colors hover:bg-sidebar-hover focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
        >
            <span className="text-xs font-semibold text-sidebar-muted">
                Next up
            </span>
            <span className="line-clamp-2 text-[14px] font-medium text-sidebar-strong">
                {nextTodo.title}
            </span>
            {nextTodo.task ? (
                <span className="truncate text-xs text-sidebar-muted">
                    {nextTodo.task.main_container.name}
                </span>
            ) : null}
        </Link>
    );
}
