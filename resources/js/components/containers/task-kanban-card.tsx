import type { DraggableAttributes } from '@dnd-kit/core';
import type { SyntheticListenerMap } from '@dnd-kit/core/dist/hooks/utilities';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import type { CSSProperties, KeyboardEvent } from 'react';
import { TaskAgentWorkingIndicator } from '@/components/containers/task-agent-working-indicator';
import { TaskKanbanCardFooter } from '@/components/containers/task-kanban-card-footer';
import {
    isTaskFinished,
    workingAgentName,
} from '@/components/containers/task-list-format';
import { TaskTagBadges } from '@/components/containers/task-tag-badges';
import type { TContainerTaskData } from '@/components/containers/types';
import { StatusRing } from '@/components/status-sets/status-ring';
import { cn } from '@/lib/utils';

interface ITaskKanbanCardProps {
    task: TContainerTaskData;
    onOpen(task: TContainerTaskData): void;
    isSortingDisabled?: boolean;
    dragListeners?: SyntheticListenerMap;
    dragAttributes?: DraggableAttributes;
    sortableRef?(node: HTMLElement | null): void;
    sortableStyle?: CSSProperties;
    /** The card's place while it is dragged: a dashed, tinted drop spot. */
    isDragging?: boolean;
    /** The tilted copy that follows the pointer in the drag overlay. */
    isOverlay?: boolean;
}

export function TaskKanbanCard({
    task,
    onOpen,
    dragListeners,
    dragAttributes,
    sortableRef,
    sortableStyle,
    isDragging = false,
    isOverlay = false,
}: ITaskKanbanCardProps) {
    const isFinished = isTaskFinished(task);

    /** Enter opens the task; Space is left to the keyboard drag sensor. */
    const handleKeyDown = (event: KeyboardEvent<HTMLLIElement>): void => {
        if (event.target === event.currentTarget && event.key === 'Enter') {
            event.preventDefault();
            onOpen(task);

            return;
        }

        dragListeners?.onKeyDown?.(event);
    };

    return (
        <li
            ref={sortableRef}
            style={sortableStyle}
            {...dragAttributes}
            {...dragListeners}
            role="button"
            tabIndex={0}
            aria-label={`Open ${task.title}`}
            onClick={() => onOpen(task)}
            onKeyDown={handleKeyDown}
            className={cn(
                'flex cursor-pointer flex-col gap-2 rounded-[10px] border border-border bg-card px-3 pt-[11px] pb-2.5 transition-[border-color,box-shadow] outline-none select-none hover:border-foreground/20 hover:shadow-sm focus-visible:ring-2 focus-visible:ring-ring',
                task.is_agent_working &&
                    'border-messages-working/50 ring-[3px] ring-messages-working/15 hover:border-messages-working/70',
                isFinished && 'opacity-80',
                isDragging &&
                    'border-[1.5px] border-dashed border-primary/40 bg-primary/5 opacity-100 shadow-none ring-0 *:invisible hover:border-primary/40 hover:shadow-none',
                isOverlay &&
                    'rotate-2 cursor-grabbing border-foreground/20 shadow-xl hover:shadow-xl',
            )}
        >
            {isFinished ? (
                <span className="flex gap-2 text-[14.5px] leading-[1.35] font-semibold break-words text-muted-foreground">
                    <StatusRing
                        type={task.viewed_status.type}
                        color={task.viewed_status.color}
                        className="mt-0.5 size-4"
                    />
                    <span className="min-w-0">{task.title}</span>
                </span>
            ) : (
                <>
                    <TaskTagBadges tags={task.tags} />
                    <span className="text-[14.5px] leading-[1.35] font-semibold break-words text-foreground">
                        {task.title}
                    </span>
                    {task.is_agent_working ? (
                        <TaskAgentWorkingIndicator
                            variant="inline"
                            agentName={workingAgentName(task)}
                        />
                    ) : null}
                    <TaskKanbanCardFooter task={task} />
                </>
            )}
        </li>
    );
}

export function SortableTaskKanbanCard(props: ITaskKanbanCardProps) {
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
        <TaskKanbanCard
            {...props}
            sortableRef={setNodeRef}
            sortableStyle={{
                transform: CSS.Transform.toString(transform),
                transition,
            }}
            isDragging={isDragging}
            dragListeners={listeners}
            dragAttributes={attributes}
        />
    );
}
