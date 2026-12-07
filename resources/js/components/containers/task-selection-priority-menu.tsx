import { Flag } from 'lucide-react';
import { TaskListPriorityFlag } from '@/components/containers/task-list-priority-flag';
import {
    capitalize,
    TASK_PRIORITIES,
} from '@/components/containers/task-priority-options';
import {
    TaskSelectionBarMenu,
    TaskSelectionMenuCount,
    TaskSelectionMenuHeading,
} from '@/components/containers/task-selection-bar-menu';
import type { ITaskSelectionMenuPlacement } from '@/components/containers/task-selection-bar-menu';
import type { TContainerTaskData } from '@/components/containers/types';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { plural } from '@/lib/plural';

type TTaskPriority = TContainerTaskData['priority'];

/** Urgent first. */
const MENU_PRIORITIES = [...TASK_PRIORITIES].reverse();

export interface ITaskSelectionPriorityMenuProps extends ITaskSelectionMenuPlacement {
    tasks: TContainerTaskData[];
    onSelect(priority: TTaskPriority): void;
}

/** Urgent to Low, or no priority, with how many selected tasks already have each. */
export function TaskSelectionPriorityMenu({
    tasks,
    onSelect,
    variant,
    label = 'Priority',
}: ITaskSelectionPriorityMenuProps) {
    const countOf = (priority: TTaskPriority): number =>
        tasks.filter((task) => task.priority === priority).length;

    return (
        <TaskSelectionBarMenu
            icon={Flag}
            label={label}
            variant={variant}
            contentClassName="w-56"
        >
            <TaskSelectionMenuHeading>
                Set priority for {plural(tasks.length, 'task')}
            </TaskSelectionMenuHeading>
            {MENU_PRIORITIES.map((priority) => (
                <DropdownMenuItem
                    key={priority}
                    onSelect={() => onSelect(priority)}
                >
                    <TaskListPriorityFlag priority={priority} />
                    <span className="flex-1">{capitalize(priority)}</span>
                    <TaskSelectionMenuCount count={countOf(priority)} />
                </DropdownMenuItem>
            ))}
            <DropdownMenuSeparator />
            <DropdownMenuItem onSelect={() => onSelect(null)}>
                <TaskListPriorityFlag priority={null} />
                <span className="flex-1">No priority</span>
                <TaskSelectionMenuCount count={countOf(null)} />
            </DropdownMenuItem>
        </TaskSelectionBarMenu>
    );
}
