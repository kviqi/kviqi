import type { DraggableAttributes } from '@dnd-kit/core';
import type { SyntheticListenerMap } from '@dnd-kit/core/dist/hooks/utilities';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import type { CSSProperties } from 'react';
import { mapTaskDataToContainerTaskData } from '@/components/containers/map-task-data-to-container-task';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import { TaskRow } from '@/components/containers/task-row';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { useTaskSubtasks } from '@/hooks/use-task-subtasks';

export interface ITaskListParentItemProps {
    task: TContainerTaskData;
    container: TContainerData;
    statuses: TStatusData[];
    visibleColumns: TTaskListColumnKey[];
    expanded: boolean;
    onToggleExpanded(): void;
    onOpen(task: TContainerTaskData): void;
    dragAttributes?: DraggableAttributes;
    dragListeners?: SyntheticListenerMap;
    isSortingDisabled?: boolean;
    sortableRef?(node: HTMLElement | null): void;
    sortableStyle?: CSSProperties;
    isDragging?: boolean;
}

function TaskListParentItem({
    task,
    container,
    statuses,
    visibleColumns,
    expanded,
    onToggleExpanded,
    onOpen,
    dragAttributes,
    dragListeners,
    sortableRef,
    sortableStyle,
    isDragging = false,
}: ITaskListParentItemProps) {
    const { subtasks, isLoading } = useTaskSubtasks(task.public_id, expanded);

    return (
        <>
            <TaskRow
                task={task}
                container={container}
                statuses={statuses}
                visibleColumns={visibleColumns}
                variant="parent"
                expanded={expanded}
                onToggleExpanded={onToggleExpanded}
                onOpen={onOpen}
                sortableRef={sortableRef}
                sortableStyle={sortableStyle}
                isDragging={isDragging}
                dragAttributes={dragAttributes}
                dragListeners={dragListeners}
            />
            {expanded && isLoading ? (
                <li className="flex h-9 items-center pl-14 text-[13px] text-muted-foreground">
                    Loading subtasks…
                </li>
            ) : null}
            {expanded
                ? subtasks.map((subtask) => (
                      <TaskRow
                          key={subtask.public_id}
                          task={mapTaskDataToContainerTaskData(
                              subtask,
                              container,
                          )}
                          container={container}
                          statuses={statuses}
                          visibleColumns={visibleColumns}
                          variant="subtask"
                          onOpen={onOpen}
                      />
                  ))
                : null}
        </>
    );
}

export function SortableTaskListParentItem(props: ITaskListParentItemProps) {
    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({
        id: props.task.public_id,
        disabled: props.isSortingDisabled,
        data: {
            type: 'task',
            statusKey: props.task.viewed_status.key,
        },
    });

    return (
        <TaskListParentItem
            {...props}
            sortableRef={setNodeRef}
            sortableStyle={{
                transform: CSS.Transform.toString(transform),
                transition,
            }}
            isDragging={isDragging}
            dragAttributes={attributes}
            dragListeners={listeners}
        />
    );
}
