import { useTaskSelection } from '@/components/containers/task-selection-context';

/**
 * On phones, while tasks are selected, the top bar becomes Cancel,
 * "N selected" and Select all.
 */
export function TaskSelectionPhoneHeader() {
    const { selectedTasks, selectableCount, clear, selectAll } =
        useTaskSelection();
    const count = selectedTasks.length;

    if (count === 0) {
        return null;
    }

    const allSelected = count >= selectableCount;

    return (
        <div className="fixed inset-x-0 top-0 z-40 flex h-13 animate-in items-center justify-between border-b border-border bg-background px-2 duration-150 fade-in md:hidden">
            <button
                type="button"
                onClick={clear}
                className="min-h-11 rounded-lg px-3 text-[15px] font-medium text-primary outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                Cancel
            </button>
            <span
                className="text-[15px] font-semibold text-foreground"
                aria-live="polite"
            >
                {count} selected
            </span>
            <button
                type="button"
                onClick={allSelected ? clear : selectAll}
                className="min-h-11 rounded-lg px-3 text-[15px] font-medium text-primary outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                {allSelected ? 'Deselect all' : 'Select all'}
            </button>
        </div>
    );
}
