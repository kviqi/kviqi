import { TaskAgentWorkingIndicator } from '@/components/containers/task-agent-working-indicator';
import { TaskListExpandButton } from '@/components/containers/task-list-expand-button';
import { workingAgentName } from '@/components/containers/task-list-format';
import { TaskListSubtaskBranchIcon } from '@/components/containers/task-list-subtask-icons';
import { TaskTagBadges } from '@/components/containers/task-tag-badges';
import { TaskTypeIcon } from '@/components/containers/task-type-icon';
import { TASK_TYPE_LABELS } from '@/components/containers/task-type-options';
import type { TContainerTaskData } from '@/components/containers/types';
import { cn } from '@/lib/utils';

export interface ITaskRowTitleCellProps {
    task: TContainerTaskData;
    isSubtaskRow: boolean;
    isFinished: boolean;
    expanded: boolean;
    onToggleExpanded?(): void;
}

/** The title with its type, agent at work, tags and subtask toggle. */
export function TaskRowTitleCell({
    task,
    isSubtaskRow,
    isFinished,
    expanded,
    onToggleExpanded,
}: ITaskRowTitleCellProps) {
    const canExpand =
        !isSubtaskRow && task.subtasks_count > 0 && onToggleExpanded;

    return (
        <div
            className={cn(
                'flex min-w-0 items-center gap-2',
                isSubtaskRow && 'pl-6',
            )}
        >
            {isSubtaskRow ? (
                <TaskListSubtaskBranchIcon className="text-muted-foreground" />
            ) : null}
            {task.type !== 'task' ? (
                <span
                    role="img"
                    aria-label={TASK_TYPE_LABELS[task.type]}
                    title={TASK_TYPE_LABELS[task.type]}
                >
                    <TaskTypeIcon type={task.type} className="size-3.5" />
                </span>
            ) : null}
            <span
                className={cn(
                    'min-w-0 truncate text-[14.5px]',
                    isSubtaskRow || isFinished
                        ? 'text-muted-foreground'
                        : 'font-medium text-foreground',
                    task.viewed_status.type === 'closed' && 'line-through',
                )}
            >
                {task.title}
            </span>
            {task.is_agent_working ? (
                <TaskAgentWorkingIndicator agentName={workingAgentName(task)} />
            ) : null}
            <TaskTagBadges
                tags={task.tags}
                className="hidden shrink-0 flex-nowrap overflow-hidden md:flex"
            />
            {canExpand ? (
                <TaskListExpandButton
                    expanded={expanded}
                    onToggle={onToggleExpanded}
                    taskTitle={task.title}
                    count={task.subtasks_count}
                />
            ) : null}
            {!task.is_main_container ? (
                <span className="hidden shrink-0 rounded-[5px] border border-border px-1.5 text-xs text-muted-foreground sm:inline">
                    Secondary
                </span>
            ) : null}
        </div>
    );
}
