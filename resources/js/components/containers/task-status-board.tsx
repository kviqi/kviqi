import { useMemo } from 'react';
import { TaskBoardDnd } from '@/components/containers/task-board-dnd';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import { TaskListProvider } from '@/components/containers/task-list-context';
import type { ITaskListContextValue } from '@/components/containers/task-list-context';
import { TaskListDragPreview } from '@/components/containers/task-list-drag-preview';
import { TaskListHeaderRow } from '@/components/containers/task-list-header-row';
import { TaskStatusSection } from '@/components/containers/task-status-section';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusSummary,
} from '@/components/containers/types';
import { useExpandedTaskIds } from '@/hooks/use-expanded-task-ids';
import { useTaskBoard } from '@/hooks/use-task-board';

interface ITaskStatusBoardProps {
    container: TContainerData;
    tasks: TContainerTaskData[];
    statusSummaries: TStatusSummary[];
    visibleColumns: TTaskListColumnKey[];
    includeDone?: boolean;
    canAddTasks?: boolean;
    draft: ITaskDraftControl;
}

/** The list layout: one collapsible section per status, with drag and drop. */
export function TaskStatusBoard({
    container,
    tasks,
    statusSummaries,
    visibleColumns,
    includeDone = false,
    canAddTasks = false,
    draft,
}: ITaskStatusBoardProps) {
    const board = useTaskBoard({
        container,
        tasks,
        statusSummaries,
        includeDone,
    });
    const { isExpanded, toggleExpanded } = useExpandedTaskIds();
    const { openTask, dnd } = board;
    const listContext = useMemo<ITaskListContextValue>(
        () => ({
            container,
            visibleColumns,
            onOpenTask: openTask,
            isTaskExpanded: isExpanded,
            onToggleTaskExpanded: toggleExpanded,
            isSortingDisabled: dnd.isPersisting,
            canAddTasks,
            draft,
        }),
        [
            container,
            visibleColumns,
            openTask,
            isExpanded,
            toggleExpanded,
            dnd.isPersisting,
            canAddTasks,
            draft,
        ],
    );

    return (
        <TaskListProvider value={listContext}>
            <TaskListHeaderRow visibleColumns={visibleColumns} />
            <TaskBoardDnd
                board={board}
                container={container}
                renderOverlay={(task) => <TaskListDragPreview task={task} />}
            >
                <div className="flex flex-col gap-1">
                    {board.statuses.map((status) => (
                        <TaskStatusSection
                            key={status.key}
                            status={status}
                            tasks={dnd.tasksByStatus[status.key] ?? []}
                            summary={board.summaryByKey.get(status.key)}
                        />
                    ))}
                </div>
            </TaskBoardDnd>
        </TaskListProvider>
    );
}
