import { Flag } from 'lucide-react';
import type { TContainerTaskData } from '@/components/containers/types';
import { cn } from '@/lib/utils';

type TTaskPriority = NonNullable<TContainerTaskData['priority']>;

const PRIORITY_FLAG_CLASS_NAMES: Record<TTaskPriority, string> = {
    low: 'fill-priority-low text-priority-low',
    medium: 'text-muted-foreground/60',
    high: 'fill-priority-high text-priority-high',
    urgent: 'fill-priority-urgent text-priority-urgent',
};

const PRIORITY_LABELS: Record<TTaskPriority, string> = {
    low: 'Low priority',
    medium: 'Medium priority',
    high: 'High priority',
    urgent: 'Urgent priority',
};

export interface ITaskListPriorityFlagProps {
    priority: TContainerTaskData['priority'];
    className?: string;
}

export function TaskListPriorityFlag({
    priority,
    className,
}: ITaskListPriorityFlagProps) {
    if (!priority) {
        return (
            <span className={cn('block size-[15px]', className)} aria-hidden />
        );
    }

    return (
        <Flag
            role="img"
            strokeWidth={1.8}
            className={cn(
                'size-[15px] shrink-0',
                PRIORITY_FLAG_CLASS_NAMES[priority],
                className,
            )}
            aria-label={PRIORITY_LABELS[priority]}
        />
    );
}
