import { MAX_BULK_TASKS } from '@/hooks/use-bulk-task-actions';
import { cn } from '@/lib/utils';

/** True when more tasks are selected than one bulk change takes. */
export function isOverBulkLimit(count: number): boolean {
    return count > MAX_BULK_TASKS;
}

/** Says why the selection bar's changes are off: too many tasks selected. */
export function TaskSelectionLimitHint({ className }: { className?: string }) {
    return (
        <span
            role="status"
            className={cn('text-[12.5px] whitespace-nowrap', className)}
        >
            Select up to {MAX_BULK_TASKS} tasks
        </span>
    );
}
