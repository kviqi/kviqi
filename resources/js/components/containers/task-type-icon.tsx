import type { LucideIcon } from 'lucide-react';
import { Bug, Lightbulb, ListTodo, StickyNote } from 'lucide-react';
import type { TContainerTaskData } from '@/components/containers/types';
import { cn } from '@/lib/utils';

type TTaskType = TContainerTaskData['type'];

const TASK_TYPE_ICONS: Record<TTaskType, LucideIcon> = {
    bug: Bug,
    task: ListTodo,
    idea: Lightbulb,
    notes: StickyNote,
};

export interface ITaskTypeIconProps {
    type: TTaskType;
    className?: string;
}

export function TaskTypeIcon({ type, className }: ITaskTypeIconProps) {
    const Icon = TASK_TYPE_ICONS[type];

    return (
        <Icon
            className={cn('h-4 w-4 shrink-0 text-muted-foreground', className)}
            aria-hidden
        />
    );
}
