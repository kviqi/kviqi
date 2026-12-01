import { daysFromToday, formatTaskDueDate, localDayOf } from '@/lib/dates';

type TTodoDates = Pick<
    App.Actions.Todo.Data.TodoData,
    'deadline' | 'todo_date'
>;

const RELATIVE_DAYS = new Set(['Today', 'Tomorrow', 'Yesterday']);

function dayOf(value: string | null): string | null {
    return value ? value.slice(0, 10) : null;
}

/** When a todo is due: its deadline or plan date, whichever comes first. */
export function todoDueDate(todo: TTodoDates): string | null {
    const deadline = dayOf(todo.deadline);
    const planned = dayOf(todo.todo_date);

    if (deadline === null || planned === null) {
        return deadline ?? planned;
    }

    return planned < deadline ? planned : deadline;
}

/**
 * A day to follow a word, as in "Due today" or "Plan Thu". Before hydration
 * (`now` is null) it is the plain date.
 */
export function formatTodoDay(value: string, now: Date | null): string {
    const label = formatTaskDueDate(value.slice(0, 10), now);

    return RELATIVE_DAYS.has(label) ? label.toLowerCase() : label;
}

/** Whether a reminder is still to come. Never before hydration. */
export function isReminderAhead(
    value: string | null,
    now: Date | null,
): boolean {
    return (
        value !== null &&
        now !== null &&
        new Date(value).getTime() > now.getTime()
    );
}

/** "15:00" today, "Thu 15:00" this week, else "Nov 24, 15:00". */
export function formatRemindTime(value: string, now: Date): string {
    const date = new Date(value);
    const time = date.toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });
    const days = daysFromToday(localDayOf(value), now);

    if (days === 0) {
        return time;
    }

    if (days > 0 && days < 7) {
        return `${date.toLocaleDateString(undefined, { weekday: 'short' })} ${time}`;
    }

    return `${date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })}, ${time}`;
}
