import { TaskListPriorityFlag } from '@/components/containers/task-list-priority-flag';
import {
    capitalize,
    TASK_PRIORITIES,
    TASK_ROIS,
} from '@/components/containers/task-priority-options';
import type { IPropertySelectOption } from '@/components/containers/task-property-controls';

/** Select values use 'none' for "not set"; the form uses an empty string. */
export function noneToEmpty<T extends string>(value: string): T | '' {
    return value === 'none' ? '' : (value as T);
}

export const PRIORITY_OPTIONS: IPropertySelectOption[] = [
    { value: 'none', label: 'None' },
    ...TASK_PRIORITIES.map((priority) => ({
        value: priority,
        label: capitalize(priority),
        icon: <TaskListPriorityFlag priority={priority} />,
    })),
];

export const ROI_OPTIONS: IPropertySelectOption[] = [
    { value: 'none', label: 'None' },
    ...TASK_ROIS.map((roi) => ({ value: roi, label: capitalize(roi) })),
];
