import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { show as showTask } from '@/routes/tasks';

type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoLinkedCardProps {
    todo: TTodoData;
}

/**
 * What a todo links to: its task, and the start of the comment it came from,
 * as a card that opens the task.
 */
export function TodoLinkedCard({ todo }: ITodoLinkedCardProps) {
    if (todo.task === null) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2">
            <span className="text-[13px] font-semibold">Linked to</span>
            <Link
                href={showTask(todo.task.public_id)}
                className="flex items-start gap-3 rounded-xl border px-3.5 py-3 transition-colors hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
            >
                <span className="flex min-w-0 flex-1 flex-col gap-1">
                    <span className="truncate text-xs text-muted-foreground">
                        {todo.task.main_container.name} / {todo.task.title}
                    </span>
                    {todo.comment ? (
                        <span className="line-clamp-2 text-[13.5px] text-foreground/85">
                            {todo.comment.author_name
                                ? `${todo.comment.author_name}: `
                                : ''}
                            {todo.comment.body_excerpt}
                        </span>
                    ) : null}
                </span>
                <ArrowUpRight
                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    aria-hidden
                />
            </Link>
        </div>
    );
}
