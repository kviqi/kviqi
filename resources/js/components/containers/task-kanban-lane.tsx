import { useDroppable } from '@dnd-kit/core';
import {
    SortableContext,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import { TaskDraftRow } from '@/components/containers/task-draft-row';
import { SortableTaskKanbanCard } from '@/components/containers/task-kanban-card';
import { TaskKanbanLaneFrame } from '@/components/containers/task-kanban-lane-frame';
import type {
    TContainerTaskData,
    TStatusData,
    TStatusSummary,
} from '@/components/containers/types';
import { sortableTaskIds, statusDroppableId } from '@/lib/task-list-dnd';

interface ITaskKanbanLaneProps {
    containerPublicId: string;
    status: TStatusData;
    tasks: TContainerTaskData[];
    summary?: TStatusSummary;
    onOpenTask(task: TContainerTaskData): void;
    isSortingDisabled?: boolean;
    canAddTasks?: boolean;
    draft: ITaskDraftControl;
}

/** One status's lane of sortable cards; cards can be dropped anywhere on it. */
export function TaskKanbanLane({
    containerPublicId,
    status,
    tasks,
    summary,
    onOpenTask,
    isSortingDisabled,
    canAddTasks = false,
    draft,
}: ITaskKanbanLaneProps) {
    const { setNodeRef, isOver } = useDroppable({
        id: statusDroppableId(status.key),
        data: { type: 'status', statusKey: status.key },
    });
    const cards = tasks.filter((task) => !task.is_subtask);

    return (
        <TaskKanbanLaneFrame
            status={status}
            count={cards.length}
            summary={summary}
            dropRef={setNodeRef}
            isOver={isOver}
            canAddTasks={canAddTasks}
            draft={draft}
        >
            <SortableContext
                items={sortableTaskIds(tasks)}
                strategy={verticalListSortingStrategy}
            >
                {cards.map((task) => (
                    <SortableTaskKanbanCard
                        key={task.public_id}
                        task={task}
                        onOpen={onOpenTask}
                        isSortingDisabled={isSortingDisabled}
                    />
                ))}
                <TaskDraftRow
                    containerPublicId={containerPublicId}
                    statusKey={status.key}
                    tasks={tasks}
                    draft={draft}
                    onOpenTask={onOpenTask}
                    variant="board"
                />
            </SortableContext>
        </TaskKanbanLaneFrame>
    );
}
