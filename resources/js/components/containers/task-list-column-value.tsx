import { formatTaskListColumnValue } from '@/components/containers/task-list-columns';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import type { TContainerTaskData } from '@/components/containers/types';

export interface ITaskListColumnValueProps {
    columnKey: TTaskListColumnKey;
    task: TContainerTaskData;
}

export function TaskListColumnValue({
    columnKey,
    task,
}: ITaskListColumnValueProps) {
    const value = formatTaskListColumnValue(columnKey, task);

    return (
        <span
            className="block truncate text-[13.5px] text-foreground/80"
            title={value}
        >
            {value}
        </span>
    );
}
