import {
    AssignedAvatarStack,
    UnassignedTile,
} from '@/components/containers/task-assign-box-parts';
import { TaskDueDate } from '@/components/containers/task-due-date';
import { TaskListSubtaskCountBadge } from '@/components/containers/task-list-expand-button';
import { TaskListPriorityFlag } from '@/components/containers/task-list-priority-flag';
import type { TContainerTaskData } from '@/components/containers/types';

const MAX_VISIBLE_ASSIGNEES = 2;

export interface ITaskKanbanCardFooterProps {
    task: TContainerTaskData;
}

/** Priority, subtasks and points on the left; due date and assignees on the right. */
export function TaskKanbanCardFooter({ task }: ITaskKanbanCardFooterProps) {
    return (
        <div className="flex min-w-0 items-center gap-2.5 text-[12.5px] text-muted-foreground">
            {task.priority ? (
                <TaskListPriorityFlag
                    priority={task.priority}
                    className="size-[13px]"
                />
            ) : null}
            {task.subtasks_count > 0 ? (
                <TaskListSubtaskCountBadge count={task.subtasks_count} />
            ) : null}
            {task.sprint_points !== null ? (
                <span className="shrink-0">{task.sprint_points} pts</span>
            ) : null}
            {!task.is_main_container ? (
                <span className="truncate">Secondary</span>
            ) : null}
            <span className="ml-auto" />
            {task.due_date ? (
                <TaskDueDate task={task} className="shrink-0" />
            ) : null}
            {task.assignees.length > 0 ? (
                <span
                    className="flex shrink-0"
                    title={task.assignees
                        .map((assignee) => assignee.name)
                        .join(', ')}
                >
                    <AssignedAvatarStack
                        people={task.assignees}
                        max={MAX_VISIBLE_ASSIGNEES}
                        avatarClassName="size-[22px] text-[10.5px]"
                        ringClassName="ring-card"
                    />
                </span>
            ) : (
                <>
                    <UnassignedTile className="size-[22px]" />
                    <span className="sr-only">Unassigned</span>
                </>
            )}
        </div>
    );
}
