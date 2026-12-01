import type { TContainerTaskData } from '@/components/containers/types';

export type TTaskPriority = NonNullable<TContainerTaskData['priority']>;

export type TTaskRoi = NonNullable<TContainerTaskData['roi']>;

export const TASK_PRIORITIES: TTaskPriority[] = [
    'low',
    'medium',
    'high',
    'urgent',
];

export const TASK_ROIS: TTaskRoi[] = ['low', 'medium', 'high'];

/** "high" → "High", for priority and ROI labels. */
export function capitalize(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}
