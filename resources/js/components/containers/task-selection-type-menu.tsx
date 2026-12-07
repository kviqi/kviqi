import { Check, Shapes } from 'lucide-react';
import {
    TaskSelectionBarMenu,
    TaskSelectionMenuHeading,
} from '@/components/containers/task-selection-bar-menu';
import type { ITaskSelectionMenuPlacement } from '@/components/containers/task-selection-bar-menu';
import { TaskTypeIcon } from '@/components/containers/task-type-icon';
import {
    TASK_TYPE_LABELS,
    TASK_TYPES,
} from '@/components/containers/task-type-options';
import type { TContainerTaskData } from '@/components/containers/types';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { plural } from '@/lib/plural';

type TTaskType = TContainerTaskData['type'];

export interface ITaskSelectionTypeMenuProps extends ITaskSelectionMenuPlacement {
    tasks: TContainerTaskData[];
    onSelect(type: TTaskType): void;
}

/** Task, Bug, Idea or Notes for every selected task; a check on the one they all share. */
export function TaskSelectionTypeMenu({
    tasks,
    onSelect,
    variant,
    label = 'Type',
}: ITaskSelectionTypeMenuProps) {
    const sharedType = tasks.every((task) => task.type === tasks[0]?.type)
        ? tasks[0]?.type
        : undefined;

    return (
        <TaskSelectionBarMenu
            icon={Shapes}
            label={label}
            variant={variant}
            contentClassName="w-56"
        >
            <TaskSelectionMenuHeading>
                Set type for {plural(tasks.length, 'task')}
            </TaskSelectionMenuHeading>
            {TASK_TYPES.map((type) => (
                <DropdownMenuItem key={type} onSelect={() => onSelect(type)}>
                    <TaskTypeIcon type={type} />
                    <span className="flex-1">{TASK_TYPE_LABELS[type]}</span>
                    {type === sharedType ? (
                        <Check
                            aria-label="All of them"
                            className="size-4 text-muted-foreground"
                        />
                    ) : null}
                </DropdownMenuItem>
            ))}
        </TaskSelectionBarMenu>
    );
}
