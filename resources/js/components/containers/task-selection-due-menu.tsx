import { CalendarDays, Check, X } from 'lucide-react';
import { useState } from 'react';
import { TaskDueDateMenuField } from '@/components/containers/task-due-date-menu-field';
import { TaskSelectionBarMenu } from '@/components/containers/task-selection-bar-menu';
import type { ITaskSelectionMenuPlacement } from '@/components/containers/task-selection-bar-menu';
import type { TContainerTaskData } from '@/components/containers/types';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { plural } from '@/lib/plural';

export interface ITaskSelectionDueMenuProps {
    tasks: TContainerTaskData[];
    /** `null` clears the due date. */
    onSelect(dueDate: string | null): void;
}

/** The date they share, so the field starts there; otherwise empty. */
function sharedDueDate(tasks: TContainerTaskData[]): string {
    const first = tasks[0]?.due_date ?? null;

    return first !== null && tasks.every((task) => task.due_date === first)
        ? first.slice(0, 10)
        : '';
}

function DueMenuBody({ tasks, onSelect }: ITaskSelectionDueMenuProps) {
    const [dueDate, setDueDate] = useState(() => sharedDueDate(tasks));
    const apply = (): void => {
        if (dueDate !== '') {
            onSelect(dueDate);
        }
    };

    return (
        <>
            <TaskDueDateMenuField
                value={dueDate}
                onChange={setDueDate}
                onSubmit={apply}
            />
            <DropdownMenuItem disabled={dueDate === ''} onSelect={apply}>
                <Check aria-hidden />
                Set for {plural(tasks.length, 'task')}
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem onSelect={() => onSelect(null)}>
                <X aria-hidden />
                Clear due date
            </DropdownMenuItem>
        </>
    );
}

/** One due date for every selected task, or none. */
export function TaskSelectionDueMenu({
    variant,
    label = 'Due',
    ...props
}: ITaskSelectionDueMenuProps & ITaskSelectionMenuPlacement) {
    return (
        <TaskSelectionBarMenu
            icon={CalendarDays}
            label={label}
            variant={variant}
            contentClassName="w-60"
        >
            <DueMenuBody {...props} />
        </TaskSelectionBarMenu>
    );
}
