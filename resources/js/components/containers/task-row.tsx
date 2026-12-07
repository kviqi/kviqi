import type { DraggableAttributes } from '@dnd-kit/core';
import type { SyntheticListenerMap } from '@dnd-kit/core/dist/hooks/utilities';
import { usePage } from '@inertiajs/react';
import type { CSSProperties, KeyboardEvent, MouseEvent } from 'react';
import { TaskAssignBox } from '@/components/containers/task-assign-box';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import { isTaskFinished } from '@/components/containers/task-list-format';
import {
    getTaskListGridStyle,
    TASK_LIST_GRID_CLASS_NAME,
} from '@/components/containers/task-list-grid';
import { TaskRowMetaCells } from '@/components/containers/task-row-meta-cells';
import { TaskRowSelectCell } from '@/components/containers/task-row-select-cell';
import { TaskRowTitleCell } from '@/components/containers/task-row-title-cell';
import { TaskStatusMenu } from '@/components/containers/task-status-menu';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { useTaskRowSelection } from '@/hooks/use-task-row-selection';
import { cn } from '@/lib/utils';
import type { Auth } from '@/types';

interface ITaskRowProps {
    task: TContainerTaskData;
    container: TContainerData;
    statuses: TStatusData[];
    visibleColumns: TTaskListColumnKey[];
    variant?: 'parent' | 'subtask';
    expanded?: boolean;
    onToggleExpanded?(): void;
    onOpen(task: TContainerTaskData): void;
    dragAttributes?: DraggableAttributes;
    dragListeners?: SyntheticListenerMap;
    sortableRef?(node: HTMLElement | null): void;
    sortableStyle?: CSSProperties;
    isDragging?: boolean;
}

export function TaskRow({
    task,
    container,
    statuses,
    visibleColumns,
    variant = 'parent',
    expanded = false,
    onToggleExpanded,
    onOpen,
    dragAttributes,
    dragListeners,
    sortableRef,
    sortableStyle,
    isDragging = false,
}: ITaskRowProps) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const isSubtaskRow = variant === 'subtask';
    const selection = useTaskRowSelection(
        task.public_id,
        !isSubtaskRow && !task.is_subtask,
        isDragging,
    );

    if (!auth.user) {
        return null;
    }

    /** Enter opens the task; Space opens it too unless it starts a drag. */
    const handleRowKeyDown = (event: KeyboardEvent<HTMLLIElement>): void => {
        const opensRow =
            event.key === 'Enter' || (!dragListeners && event.key === ' ');

        if (event.target === event.currentTarget && opensRow) {
            event.preventDefault();
            onOpen(task);

            return;
        }

        dragListeners?.onKeyDown?.(event);
    };

    const stopRowClick = (event: MouseEvent<HTMLDivElement>): void => {
        event.stopPropagation();
    };

    return (
        <li
            ref={sortableRef}
            {...dragAttributes}
            {...dragListeners}
            role="button"
            tabIndex={0}
            aria-label={`Open ${task.title}`}
            onClick={(event) => {
                if (!selection.handlesClick(event)) {
                    onOpen(task);
                }
            }}
            onKeyDown={handleRowKeyDown}
            onPointerDown={(event) => {
                dragListeners?.onPointerDown?.(event);
                selection.onPointerDown(event);
            }}
            onPointerMove={selection.onPointerMove}
            onPointerUp={selection.onPointerEnd}
            onPointerCancel={selection.onPointerEnd}
            onContextMenu={selection.onContextMenu}
            className={cn(
                TASK_LIST_GRID_CLASS_NAME,
                'group h-11 cursor-pointer rounded-lg transition-colors outline-none select-none hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset',
                isSubtaskRow && 'bg-muted/25',
                selection.isSelected && 'bg-primary/8 hover:bg-primary/12',
                isDragging &&
                    'border border-dashed border-primary/40 bg-primary/5 *:invisible hover:bg-primary/5',
            )}
            style={{
                ...getTaskListGridStyle(visibleColumns),
                ...sortableStyle,
            }}
        >
            <TaskRowSelectCell taskTitle={task.title} selection={selection} />
            <div className="flex justify-center" onClick={stopRowClick}>
                <TaskStatusMenu
                    task={task}
                    container={container}
                    statuses={statuses}
                />
            </div>
            <TaskRowTitleCell
                task={task}
                isSubtaskRow={isSubtaskRow}
                isFinished={isTaskFinished(task)}
                expanded={expanded}
                onToggleExpanded={onToggleExpanded}
            />
            <div className="flex min-w-0" onClick={stopRowClick}>
                <TaskAssignBox
                    task={task}
                    containerPublicId={container.public_id}
                    eligibleUsers={container.users}
                    currentUser={auth.user}
                    showName
                />
            </div>
            <TaskRowMetaCells task={task} visibleColumns={visibleColumns} />
        </li>
    );
}
