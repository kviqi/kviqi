import type { DraggableAttributes } from '@dnd-kit/core';
import type { SyntheticListenerMap } from '@dnd-kit/core/dist/hooks/utilities';
import { GripVertical } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface ITaskListDragHandleProps {
    className?: string;
    label?: string;
    listeners?: SyntheticListenerMap;
    attributes?: DraggableAttributes;
}

export function TaskListDragHandle({
    className,
    label = 'Drag to reorder task',
    listeners,
    attributes,
}: ITaskListDragHandleProps) {
    return (
        <button
            type="button"
            className={cn(
                'flex h-7 w-7 shrink-0 cursor-grab items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground active:cursor-grabbing',
                className,
            )}
            aria-label={label}
            onClick={(event) => event.stopPropagation()}
            {...attributes}
            {...listeners}
        >
            <GripVertical className="h-4 w-4" />
        </button>
    );
}
