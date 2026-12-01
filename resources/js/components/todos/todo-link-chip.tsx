import { Link } from '@inertiajs/react';
import { MessageSquareText } from 'lucide-react';
import { ContainerDot } from '@/components/containers/container-dot';
import { todoChipClass } from '@/components/todos/todo-chip-class';
import type { TTodoChipVariant } from '@/components/todos/todo-chip-class';
import { TodoMessageLink } from '@/components/todos/todo-message-link';
import { show as showTask } from '@/routes/tasks';

type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoLinkChipProps {
    todo: TTodoData;
    variant?: TTodoChipVariant;
}

/**
 * What a todo was made from: the message, the comment (opening its task), or
 * the task with its project's color. Nothing when it stands alone.
 */
export function TodoLinkChip({ todo, variant = 'chip' }: ITodoLinkChipProps) {
    if (todo.message) {
        return <TodoMessageLink message={todo.message} variant={variant} />;
    }

    if (todo.comment) {
        const label = `Comment: “${todo.comment.body_excerpt}”`;
        const content = (
            <>
                <MessageSquareText className="size-3 shrink-0" aria-hidden />
                <span className="truncate">{label}</span>
            </>
        );

        return todo.task ? (
            <Link
                href={showTask(todo.task.public_id)}
                className={todoChipClass(variant)}
            >
                {content}
            </Link>
        ) : (
            <span className={todoChipClass(variant)}>{content}</span>
        );
    }

    if (todo.task) {
        return (
            <Link
                href={showTask(todo.task.public_id)}
                className={todoChipClass(variant)}
                aria-label={`Open task ${todo.task.title} in ${todo.task.main_container.name}`}
            >
                <ContainerDot
                    publicId={todo.task.main_container.public_id}
                    className="size-[7px] rounded-[2px]"
                />
                <span className="truncate">{todo.task.title}</span>
            </Link>
        );
    }

    return null;
}
