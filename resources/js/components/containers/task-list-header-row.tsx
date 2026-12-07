import { TASK_LIST_COLUMN_LABELS } from '@/components/containers/task-list-columns';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import {
    getTaskListGridStyle,
    TASK_LIST_ASSIGNED_COLUMN_LABEL,
    TASK_LIST_DUE_COLUMN_LABEL,
    TASK_LIST_GRID_CLASS_NAME,
    TASK_LIST_POINTS_COLUMN_LABEL,
    TASK_LIST_PRIORITY_COLUMN_LABEL,
} from '@/components/containers/task-list-grid';
import { TaskSelectAllCheckbox } from '@/components/containers/task-select-all-checkbox';
import { cn } from '@/lib/utils';

export interface ITaskListHeaderRowProps {
    visibleColumns: TTaskListColumnKey[];
}

/** The column names, shown once above every status section. */
export function TaskListHeaderRow({ visibleColumns }: ITaskListHeaderRowProps) {
    return (
        <div
            className={cn(
                TASK_LIST_GRID_CLASS_NAME,
                'group h-[34px] border-b border-border text-xs font-semibold text-muted-foreground',
            )}
            style={getTaskListGridStyle(visibleColumns)}
        >
            <div className="flex justify-center">
                <TaskSelectAllCheckbox />
            </div>
            <span aria-hidden />
            <span aria-hidden className="truncate">
                Task
            </span>
            <span aria-hidden className="truncate max-sm:sr-only">
                {TASK_LIST_ASSIGNED_COLUMN_LABEL}
            </span>
            <span aria-hidden className="hidden truncate sm:block">
                {TASK_LIST_DUE_COLUMN_LABEL}
            </span>
            <span aria-hidden className="hidden truncate text-center sm:block">
                {TASK_LIST_PRIORITY_COLUMN_LABEL}
            </span>
            <span aria-hidden className="hidden truncate text-right sm:block">
                {TASK_LIST_POINTS_COLUMN_LABEL}
            </span>
            {visibleColumns.map((columnKey) => (
                <span
                    key={columnKey}
                    aria-hidden
                    className="hidden truncate sm:block"
                >
                    {TASK_LIST_COLUMN_LABELS[columnKey]}
                </span>
            ))}
        </div>
    );
}
