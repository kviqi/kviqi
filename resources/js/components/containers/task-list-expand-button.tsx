import { ChevronRight } from 'lucide-react';
import type { MouseEvent } from 'react';
import { TaskListSubtaskBranchIcon } from '@/components/containers/task-list-subtask-icons';
import { cn } from '@/lib/utils';

export interface ITaskListExpandButtonProps {
    expanded: boolean;
    onToggle(): void;
    taskTitle: string;
    /** How many subtasks the task has, shown on the button. */
    count: number;
}

/** The subtask count beside a title, which shows or hides the subtasks. */
export function TaskListExpandButton({
    expanded,
    onToggle,
    taskTitle,
    count,
}: ITaskListExpandButtonProps) {
    const label = `${expanded ? 'Hide' : 'Show'} ${count} subtasks of ${taskTitle}`;

    const handleClick = (event: MouseEvent<HTMLButtonElement>): void => {
        event.stopPropagation();
        onToggle();
    };

    return (
        <button
            type="button"
            aria-label={label}
            aria-expanded={expanded}
            onClick={handleClick}
            onKeyDown={(event) => event.stopPropagation()}
            className={cn(
                'inline-flex h-6 shrink-0 items-center gap-1 rounded-md px-1.5 text-[12.5px] font-medium text-muted-foreground transition-colors outline-none',
                'hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                expanded && 'bg-muted text-foreground',
            )}
        >
            <TaskListSubtaskBranchIcon />
            <span>{count}</span>
            <ChevronRight
                aria-hidden
                className={cn(
                    'size-3 transition-transform duration-150',
                    expanded && 'rotate-90',
                )}
            />
        </button>
    );
}

export interface ITaskListSubtaskCountBadgeProps {
    count: number;
}

export function TaskListSubtaskCountBadge({
    count,
}: ITaskListSubtaskCountBadgeProps) {
    return (
        <span className="inline-flex shrink-0 items-center gap-1 text-[12.5px] text-muted-foreground">
            <TaskListSubtaskBranchIcon />
            {count}
            <span className="sr-only">
                {count === 1 ? 'subtask' : 'subtasks'}
            </span>
        </span>
    );
}
