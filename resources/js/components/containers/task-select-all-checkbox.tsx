import {
    groupCheckState,
    TaskSelectionCheckbox,
} from '@/components/containers/task-selection-checkbox';
import { useOptionalTaskSelection } from '@/components/containers/task-selection-context';
import { cn } from '@/lib/utils';

/** The column header's box: selects every task in the list, or clears them. */
export function TaskSelectAllCheckbox() {
    const selection = useOptionalTaskSelection();

    if (selection === null) {
        return <span aria-hidden />;
    }

    const selectedCount = selection.selectedTasks.length;
    const state = groupCheckState(selectedCount, selection.selectableCount);

    return (
        <TaskSelectionCheckbox
            state={state}
            label={state === true ? 'Clear the selection' : 'Select all tasks'}
            disabled={selection.selectableCount === 0}
            onToggle={() =>
                state === true ? selection.clear() : selection.selectAll()
            }
            className={cn(selectedCount === 0 && 'reveal-on-hover')}
        />
    );
}
