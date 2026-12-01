import { memo } from 'react';
import { TaskDraftRow } from '@/components/containers/task-draft-row';
import { useTaskListContext } from '@/components/containers/task-list-context';
import { SortableTaskListParentItem } from '@/components/containers/task-list-parent-item';
import { TaskRow } from '@/components/containers/task-row';
import type {
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';

export interface ITaskStatusSectionRowsProps {
    status: TStatusData;
    tasks: TContainerTaskData[];
    listRef(node: HTMLElement | null): void;
}

/** A status's rows, its inline "new task" row, or a quiet empty line. */
export function TaskStatusSectionRows({
    status,
    tasks,
    listRef,
}: ITaskStatusSectionRowsProps) {
    const { container, visibleColumns, draft, onOpenTask } =
        useTaskListContext();

    return (
        <ul ref={listRef} className="flex min-h-10 flex-col">
            {tasks.map((task) => (
                <TaskListItem key={task.public_id} task={task} />
            ))}
            <TaskDraftRow
                containerPublicId={container.public_id}
                statusKey={status.key}
                tasks={tasks}
                draft={draft}
                onOpenTask={onOpenTask}
                variant="list"
                visibleColumns={visibleColumns}
            />
            {tasks.length === 0 && draft.statusKey !== status.key ? (
                <li className="flex h-10 items-center px-3.5 text-[13px] text-muted-foreground">
                    No tasks here yet. Drag one in.
                </li>
            ) : null}
        </ul>
    );
}

/** Memoised, so opening a task or dragging elsewhere leaves the row alone. */
const TaskListItem = memo(function TaskListItem({
    task,
}: {
    task: TContainerTaskData;
}) {
    const {
        container,
        visibleColumns,
        onOpenTask,
        isTaskExpanded,
        onToggleTaskExpanded,
        isSortingDisabled,
    } = useTaskListContext();
    const statuses = container.status_set.statuses;

    if (task.is_subtask) {
        return (
            <TaskRow
                task={task}
                container={container}
                statuses={statuses}
                visibleColumns={visibleColumns}
                variant="subtask"
                onOpen={onOpenTask}
            />
        );
    }

    return (
        <SortableTaskListParentItem
            task={task}
            container={container}
            statuses={statuses}
            visibleColumns={visibleColumns}
            expanded={isTaskExpanded(task.public_id)}
            onToggleExpanded={() => onToggleTaskExpanded(task.public_id)}
            onOpen={onOpenTask}
            isSortingDisabled={isSortingDisabled}
        />
    );
});
