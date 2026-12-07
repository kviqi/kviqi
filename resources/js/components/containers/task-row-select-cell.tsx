import { TaskSelectionCheckbox } from '@/components/containers/task-selection-checkbox';
import type { ITaskRowSelection } from '@/hooks/use-task-row-selection';
import { cn } from '@/lib/utils';

export interface ITaskRowSelectCellProps {
    taskTitle: string;
    selection: ITaskRowSelection;
}

/**
 * The row's select box. It shows when you point at the row or tab to it, and
 * on every row once anything is selected. Subtask rows keep the cell empty.
 */
export function TaskRowSelectCell({
    taskTitle,
    selection,
}: ITaskRowSelectCellProps) {
    if (!selection.canSelect) {
        return <span aria-hidden />;
    }

    return (
        <div className="flex justify-center">
            <TaskSelectionCheckbox
                state={selection.isSelected}
                label={`Select ${taskTitle}`}
                onToggle={selection.toggle}
                className={cn(
                    !selection.isSelecting &&
                        !selection.isSelected &&
                        'reveal-on-hover',
                )}
            />
        </div>
    );
}
