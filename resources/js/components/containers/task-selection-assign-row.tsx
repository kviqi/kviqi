import type { ReactNode } from 'react';
import {
    groupCheckState,
    TaskSelectionCheckItem,
} from '@/components/containers/task-selection-checkbox';
import type { TContainerTaskData } from '@/components/containers/types';

export interface ITaskSelectionAssignee {
    name: string;
    email: string;
}

export interface ITaskSelectionAssignRowProps {
    person: ITaskSelectionAssignee;
    icon: ReactNode;
    tasks: TContainerTaskData[];
    onToggle(person: ITaskSelectionAssignee, assign: boolean): void;
}

/**
 * One person or agent, checked when every selected task has them. Clicking
 * gives them to all, or takes them off all when checked.
 */
export function TaskSelectionAssignRow({
    person,
    icon,
    tasks,
    onToggle,
}: ITaskSelectionAssignRowProps) {
    const assignedCount = tasks.filter((task) =>
        task.assignees.some((assignee) => assignee.email === person.email),
    ).length;

    return (
        <TaskSelectionCheckItem
            state={groupCheckState(assignedCount, tasks.length)}
            onToggle={(assign) =>
                onToggle({ name: person.name, email: person.email }, assign)
            }
        >
            {icon}
            <span className="flex-1 truncate">{person.name}</span>
        </TaskSelectionCheckItem>
    );
}
