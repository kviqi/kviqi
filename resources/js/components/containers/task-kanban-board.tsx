import { TaskBoardDnd } from '@/components/containers/task-board-dnd';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import { TaskKanbanCard } from '@/components/containers/task-kanban-card';
import { TaskKanbanLane } from '@/components/containers/task-kanban-lane';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusSummary,
} from '@/components/containers/types';
import { useDragToScroll } from '@/hooks/use-drag-to-scroll';
import { useTaskBoard } from '@/hooks/use-task-board';
import { cn } from '@/lib/utils';

interface ITaskKanbanBoardProps {
    container: TContainerData;
    tasks: TContainerTaskData[];
    statusSummaries: TStatusSummary[];
    includeDone?: boolean;
    canAddTasks?: boolean;
    draft: ITaskDraftControl;
}

/** The board layout: one lane per status, with drag and drop between lanes. */
export function TaskKanbanBoard({
    container,
    tasks,
    statusSummaries,
    includeDone = false,
    canAddTasks = false,
    draft,
}: ITaskKanbanBoardProps) {
    const board = useTaskBoard({
        container,
        tasks,
        statusSummaries,
        includeDone,
    });
    const { scrollRef, isPanning } = useDragToScroll();

    return (
        <TaskBoardDnd
            board={board}
            container={container}
            renderOverlay={(task) => (
                <ul className="w-full">
                    <TaskKanbanCard
                        task={task}
                        onOpen={() => undefined}
                        isOverlay
                    />
                </ul>
            )}
        >
            <div
                ref={scrollRef}
                className={cn(
                    // Fills the page below the toolbar and scrolls only
                    // sideways: the lanes scroll their own cards.
                    'mt-[18px] flex min-h-80 flex-1 items-start gap-3.5 overflow-x-auto overflow-y-hidden pb-3',
                    isPanning && 'cursor-grabbing',
                )}
            >
                {board.statuses.map((status) => (
                    <TaskKanbanLane
                        key={status.key}
                        containerPublicId={container.public_id}
                        status={status}
                        tasks={board.dnd.tasksByStatus[status.key] ?? []}
                        summary={board.summaryByKey.get(status.key)}
                        onOpenTask={board.openTask}
                        isSortingDisabled={board.dnd.isPersisting}
                        canAddTasks={canAddTasks}
                        draft={draft}
                    />
                ))}
            </div>
        </TaskBoardDnd>
    );
}
