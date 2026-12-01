import { isTaskOverdue } from '@/components/containers/task-list-format';
import type { TContainerTaskData } from '@/components/containers/types';
import { useNow } from '@/hooks/use-now';
import { formatTaskDueDate } from '@/lib/dates';
import { cn } from '@/lib/utils';

export interface ITaskDueDateProps {
    task: TContainerTaskData;
    className?: string;
}

/**
 * A task's due date in the surrounding text color, or in red (with "Overdue"
 * for screen readers) once it has passed. "Today" and "Overdue" depend on the
 * browser's clock, so the server renders the plain date and the browser fills
 * in the rest after hydration.
 */
export function TaskDueDate({ task, className }: ITaskDueDateProps) {
    const now = useNow();

    if (!task.due_date) {
        return (
            <span className={cn('text-muted-foreground', className)}>
                <span aria-hidden>—</span>
                <span className="sr-only">No due date</span>
            </span>
        );
    }

    const isOverdue = isTaskOverdue(task, now);

    return (
        <time
            dateTime={task.due_date}
            className={cn(
                'truncate',
                isOverdue && 'font-medium text-destructive',
                className,
            )}
        >
            {isOverdue ? <span className="sr-only">Overdue: </span> : null}
            {formatTaskDueDate(task.due_date, now)}
        </time>
    );
}
