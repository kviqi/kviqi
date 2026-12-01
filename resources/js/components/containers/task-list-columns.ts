import { capitalize } from '@/components/containers/task-priority-options';
import type { TContainerTaskData } from '@/components/containers/types';
import { parseDateOnly } from '@/lib/dates';
import { formatTimeEstimateHours } from '@/lib/time-estimate';

/** Optional columns; assignee, due date, priority and points are always shown. */
export const TASK_LIST_COLUMN_KEYS = [
    'time_estimate',
    'roi',
    'responsible_team',
    'created_at',
] as const;

export type TTaskListColumnKey = (typeof TASK_LIST_COLUMN_KEYS)[number];

export const TASK_LIST_COLUMN_LABELS: Record<TTaskListColumnKey, string> = {
    time_estimate: 'Time estimate',
    roi: 'ROI',
    responsible_team: 'Responsible team',
    created_at: 'Created at',
};

export const TASK_LIST_COLUMNS_STORAGE_KEY =
    'container-task-list-visible-columns';

export function isTaskListColumnKey(
    value: string,
): value is TTaskListColumnKey {
    return TASK_LIST_COLUMN_KEYS.includes(value as TTaskListColumnKey);
}

export function formatTaskListColumnValue(
    columnKey: TTaskListColumnKey,
    task: TContainerTaskData,
): string {
    switch (columnKey) {
        case 'time_estimate':
            return formatTimeEstimate(task.time_estimate_minutes);
        case 'roi':
            return task.roi ? capitalize(task.roi) : '—';
        case 'responsible_team':
            return task.team?.name ?? '—';
        case 'created_at':
            return formatDate(task.created_at);
    }
}

function formatTimeEstimate(minutes: number | null): string {
    if (minutes === null) {
        return '—';
    }

    return `${formatTimeEstimateHours(minutes)}h`;
}

function formatDate(value: string): string {
    return parseDateOnly(value).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}
