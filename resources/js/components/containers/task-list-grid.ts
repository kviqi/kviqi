import type { CSSProperties } from 'react';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';

const SELECT_COLUMN_WIDTH = '28px';
const STATUS_COLUMN_WIDTH = '28px';
const ASSIGNED_COLUMN_WIDTH = '132px';
const DUE_COLUMN_WIDTH = '92px';
const PRIORITY_COLUMN_WIDTH = '40px';
const POINTS_COLUMN_WIDTH = '56px';
const OPTIONAL_COLUMN_WIDTH = '112px';

export const TASK_LIST_ASSIGNED_COLUMN_LABEL = 'Assignee';
export const TASK_LIST_DUE_COLUMN_LABEL = 'Due';
export const TASK_LIST_PRIORITY_COLUMN_LABEL = 'Prio';
export const TASK_LIST_POINTS_COLUMN_LABEL = 'Points';

/**
 * Rows share one grid. Phones show the select box, the status, the task and
 * its assignee; from `sm` up the template comes from `--task-list-columns`.
 */
export const TASK_LIST_GRID_CLASS_NAME =
    'grid grid-cols-[28px_28px_minmax(0,1fr)_auto] items-center gap-x-2 pr-3 pl-1 sm:grid-cols-(--task-list-columns) sm:gap-x-2.5 sm:pr-4';

function getTaskListGridTemplateColumns(
    visibleColumns: TTaskListColumnKey[],
): string {
    return [
        SELECT_COLUMN_WIDTH,
        STATUS_COLUMN_WIDTH,
        'minmax(0, 1fr)',
        ASSIGNED_COLUMN_WIDTH,
        DUE_COLUMN_WIDTH,
        PRIORITY_COLUMN_WIDTH,
        POINTS_COLUMN_WIDTH,
        ...visibleColumns.map(() => OPTIONAL_COLUMN_WIDTH),
    ].join(' ');
}

export function getTaskListGridStyle(
    visibleColumns: TTaskListColumnKey[],
): CSSProperties {
    return {
        '--task-list-columns': getTaskListGridTemplateColumns(visibleColumns),
    } as CSSProperties;
}
