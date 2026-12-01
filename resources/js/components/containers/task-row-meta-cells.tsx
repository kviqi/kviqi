import { TaskDueDate } from '@/components/containers/task-due-date';
import { TaskListColumnValue } from '@/components/containers/task-list-column-value';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import { TaskListPriorityFlag } from '@/components/containers/task-list-priority-flag';
import type { TContainerTaskData } from '@/components/containers/types';

export interface ITaskRowMetaCellsProps {
    task: TContainerTaskData;
    visibleColumns: TTaskListColumnKey[];
}

/** Due date, priority, points and the optional columns; hidden on phones. */
export function TaskRowMetaCells({
    task,
    visibleColumns,
}: ITaskRowMetaCellsProps) {
    return (
        <>
            <div className="hidden min-w-0 text-[13.5px] text-foreground/80 sm:block">
                <TaskDueDate task={task} />
            </div>
            <div className="hidden justify-center sm:flex">
                <TaskListPriorityFlag priority={task.priority} />
            </div>
            <div className="hidden text-right text-[13.5px] sm:block">
                {task.sprint_points !== null ? (
                    <span className="text-foreground/80">
                        {task.sprint_points}
                        <span className="sr-only"> points</span>
                    </span>
                ) : (
                    <span className="text-muted-foreground">
                        <span aria-hidden>—</span>
                        <span className="sr-only">No points</span>
                    </span>
                )}
            </div>
            {visibleColumns.map((columnKey) => (
                <div key={columnKey} className="hidden min-w-0 sm:block">
                    <TaskListColumnValue columnKey={columnKey} task={task} />
                </div>
            ))}
        </>
    );
}
