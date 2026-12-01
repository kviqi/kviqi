import type { TContainerTaskData } from '@/components/containers/types';
import { StatusRing } from '@/components/status-sets/status-ring';

export interface ITaskListDragPreviewProps {
    task: TContainerTaskData;
}

/** The row that follows the pointer while a task is dragged in the list. */
export function TaskListDragPreview({ task }: ITaskListDragPreviewProps) {
    return (
        <div className="flex h-11 max-w-md rotate-1 cursor-grabbing items-center gap-2.5 rounded-lg border border-border bg-card px-3 text-[14.5px] font-medium text-foreground shadow-xl">
            <StatusRing
                type={task.viewed_status.type}
                color={task.viewed_status.color}
            />
            <span className="truncate">{task.title}</span>
        </div>
    );
}
