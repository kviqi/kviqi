import {
    groupCheckState,
    TaskSelectionCheckbox,
} from '@/components/containers/task-selection-checkbox';
import { useOptionalTaskSelection } from '@/components/containers/task-selection-context';
import type { TContainerTaskData } from '@/components/containers/types';
import { cn } from '@/lib/utils';

export interface ITaskStatusSectionSelectBoxProps {
    statusName: string;
    tasks: TContainerTaskData[];
}

/** A status section's box, before its chevron: selects the section's tasks. */
export function TaskStatusSectionSelectBox({
    statusName,
    tasks,
}: ITaskStatusSectionSelectBoxProps) {
    const selection = useOptionalTaskSelection();

    if (selection === null) {
        return null;
    }

    const taskIds = tasks
        .filter((task) => !task.is_subtask)
        .map((task) => task.public_id);
    const selectedCount = taskIds.filter((id) =>
        selection.isSelected(id),
    ).length;
    const state = groupCheckState(selectedCount, taskIds.length);

    return (
        <TaskSelectionCheckbox
            state={state}
            label={
                state === true
                    ? `Deselect the tasks in ${statusName}`
                    : `Select the tasks in ${statusName}`
            }
            disabled={taskIds.length === 0}
            onToggle={() => selection.setSelected(taskIds, state !== true)}
            className={cn(
                selection.selectedTasks.length === 0 && 'reveal-on-hover',
            )}
        />
    );
}
