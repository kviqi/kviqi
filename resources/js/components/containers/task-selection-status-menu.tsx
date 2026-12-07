import { CircleDashed } from 'lucide-react';
import {
    TaskSelectionBarMenu,
    TaskSelectionMenuCount,
    TaskSelectionMenuHeading,
} from '@/components/containers/task-selection-bar-menu';
import type { ITaskSelectionMenuPlacement } from '@/components/containers/task-selection-bar-menu';
import { TaskStatusMenuRows } from '@/components/containers/task-status-menu-rows';
import type {
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { plural } from '@/lib/plural';

export interface ITaskSelectionStatusMenuProps extends ITaskSelectionMenuPlacement {
    statuses: TStatusData[];
    tasks: TContainerTaskData[];
    onSelect(status: TStatusData): void;
}

/** "Set status for N tasks": the container's statuses, with how many already have each. */
export function TaskSelectionStatusMenu({
    statuses,
    tasks,
    onSelect,
    variant,
    label = 'Status',
}: ITaskSelectionStatusMenuProps) {
    return (
        <TaskSelectionBarMenu
            icon={CircleDashed}
            label={label}
            variant={variant}
        >
            <TaskSelectionMenuHeading>
                Set status for {plural(tasks.length, 'task')}
            </TaskSelectionMenuHeading>
            <TaskStatusMenuRows
                statuses={statuses}
                onSelect={onSelect}
                trailing={(status) => (
                    <TaskSelectionMenuCount
                        count={
                            tasks.filter(
                                (task) => task.viewed_status.key === status.key,
                            ).length
                        }
                    />
                )}
            />
        </TaskSelectionBarMenu>
    );
}
