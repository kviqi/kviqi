import { useDroppable } from '@dnd-kit/core';
import {
    SortableContext,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { useState } from 'react';
import { AddStatusTaskButton } from '@/components/containers/add-status-task-button';
import { useTaskListContext } from '@/components/containers/task-list-context';
import { TaskStatusSectionHeader } from '@/components/containers/task-status-section-header';
import { TaskStatusSectionRows } from '@/components/containers/task-status-section-rows';
import { TaskStatusSectionSelectBox } from '@/components/containers/task-status-section-select-box';
import type {
    TContainerTaskData,
    TStatusData,
    TStatusSummary,
} from '@/components/containers/types';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { sortableTaskIds, statusDroppableId } from '@/lib/task-list-dnd';
import { cn } from '@/lib/utils';

interface ITaskStatusSectionProps {
    status: TStatusData;
    tasks: TContainerTaskData[];
    summary?: TStatusSummary;
}

/** A collapsible status; tasks can be dropped on its header (even collapsed) or rows. */
export function TaskStatusSection({
    status,
    tasks,
    summary,
}: ITaskStatusSectionProps) {
    const droppableId = statusDroppableId(status.key);
    const dropData = { type: 'status', statusKey: status.key };
    const { setNodeRef: setHeaderRef, isOver: isOverHeader } = useDroppable({
        id: droppableId,
        data: dropData,
    });
    const { setNodeRef: setListRef, isOver: isOverList } = useDroppable({
        id: `${droppableId}:list`,
        data: dropData,
    });
    const { canAddTasks, draft } = useTaskListContext();
    const [isOpen, setIsOpen] = useState(true);
    const [seenDraftKey, setSeenDraftKey] = useState(draft.statusKey);

    /*
     * A draft started here ("New task" in the header) opens the section for
     * good, so it stays open once the task is created and the draft ends.
     * Adjusted while rendering, as React suggests for state that follows a prop.
     */
    if (draft.statusKey !== seenDraftKey) {
        setSeenDraftKey(draft.statusKey);

        if (draft.statusKey === status.key) {
            setIsOpen(true);
        }
    }

    const isExpanded = isOpen || draft.statusKey === status.key;

    return (
        <section
            aria-label={status.name}
            className={cn(
                'rounded-xl transition-colors',
                (isOverHeader || isOverList) &&
                    'bg-primary/5 ring-1 ring-primary/20',
            )}
        >
            <Collapsible open={isExpanded} onOpenChange={setIsOpen}>
                <div
                    ref={setHeaderRef}
                    className="group flex items-center gap-1.5 pt-3.5 pb-2 pl-1"
                >
                    <TaskStatusSectionSelectBox
                        statusName={status.name}
                        tasks={tasks}
                    />
                    <CollapsibleTrigger className="flex h-7 min-w-0 flex-1 items-center gap-2.5 rounded-lg px-1 text-left outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        <TaskStatusSectionHeader
                            status={status}
                            count={tasks.length}
                            summary={summary}
                            isOpen={isExpanded}
                        />
                    </CollapsibleTrigger>
                </div>
                <CollapsibleContent>
                    <SortableContext
                        items={sortableTaskIds(tasks)}
                        strategy={verticalListSortingStrategy}
                    >
                        <TaskStatusSectionRows
                            status={status}
                            tasks={tasks}
                            listRef={setListRef}
                        />
                    </SortableContext>
                    {status.type === 'open' && canAddTasks ? (
                        <AddStatusTaskButton
                            statusName={status.name}
                            onClick={() => draft.onStatusKeyChange(status.key)}
                        />
                    ) : null}
                </CollapsibleContent>
            </Collapsible>
        </section>
    );
}
