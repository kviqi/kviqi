import { DndContext, DragOverlay } from '@dnd-kit/core';
import { useId } from 'react';
import type { ReactNode } from 'react';
import { TaskDetail } from '@/components/containers/task-detail';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import type { TTaskBoard } from '@/hooks/use-task-board';

export interface ITaskBoardDndProps {
    board: TTaskBoard;
    container: TContainerData;
    /** The copy of the dragged task that follows the pointer. */
    renderOverlay(task: TContainerTaskData): ReactNode;
    children: ReactNode;
}

/**
 * Drag and drop around the list's sections or the board's lanes, and the
 * sheet of the opened task. The stable `id` keeps dnd-kit's accessibility ids
 * the same on the server and in the browser.
 */
export function TaskBoardDnd({
    board,
    container,
    renderOverlay,
    children,
}: ITaskBoardDndProps) {
    const dndId = useId();
    const { dnd, selectedTask, closeTask } = board;

    return (
        <>
            <DndContext
                id={dndId}
                sensors={dnd.sensors}
                collisionDetection={dnd.collisionDetection}
                onDragStart={dnd.handleDragStart}
                onDragOver={dnd.handleDragOver}
                onDragEnd={dnd.handleDragEnd}
                onDragCancel={dnd.handleDragCancel}
            >
                {children}
                <DragOverlay dropAnimation={null}>
                    {dnd.activeTask ? renderOverlay(dnd.activeTask) : null}
                </DragOverlay>
            </DndContext>
            <TaskDetail
                task={selectedTask}
                container={container}
                open={selectedTask !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeTask();
                    }
                }}
            />
        </>
    );
}
