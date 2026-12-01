import { Bell } from 'lucide-react';
import {
    formatRemindTime,
    formatTodoDay,
    isReminderAhead,
} from '@/components/todos/todo-dates';
import { daysFromToday, isDueDatePast, localDayOf } from '@/lib/dates';
import { cn } from '@/lib/utils';

type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoWhenProps {
    todo: TTodoData;
    now: Date | null;
    /** One label only, the most pressing, for Home. */
    isCompact?: boolean;
}

/**
 * When a todo is: its reminder in teal, its plan date and its deadline (red
 * once passed, bold today), or when it was done.
 */
export function TodoWhen({ todo, now, isCompact = false }: ITodoWhenProps) {
    if (todo.is_completed && todo.completed_at) {
        const day = now
            ? localDayOf(todo.completed_at)
            : todo.completed_at.slice(0, 10);

        return <span>Done {formatTodoDay(day, now)}</span>;
    }

    const isOverdue =
        todo.deadline !== null &&
        isDueDatePast(todo.deadline.slice(0, 10), now);
    const isDueToday =
        todo.deadline !== null &&
        now !== null &&
        daysFromToday(todo.deadline.slice(0, 10), now) === 0;
    const remindAt =
        now && todo.remind_at && isReminderAhead(todo.remind_at, now)
            ? formatRemindTime(todo.remind_at, now)
            : null;

    const deadline = todo.deadline ? (
        <span
            key="deadline"
            className={cn(
                isOverdue && 'font-medium text-destructive',
                isDueToday && 'font-medium text-foreground',
            )}
        >
            Due {formatTodoDay(todo.deadline, now)}
        </span>
    ) : null;
    const reminder = remindAt ? (
        <span
            key="reminder"
            className="inline-flex items-center gap-1 text-messages-working"
        >
            <Bell className="size-3" aria-hidden />
            <span className="sr-only">Reminds </span>
            {remindAt}
        </span>
    ) : null;
    const plan = todo.todo_date ? (
        <span key="plan">Plan {formatTodoDay(todo.todo_date, now)}</span>
    ) : null;

    if (isCompact) {
        return (isOverdue ? deadline : null) ?? reminder ?? deadline ?? plan;
    }

    return (
        <>
            {reminder}
            {plan}
            {deadline}
        </>
    );
}
