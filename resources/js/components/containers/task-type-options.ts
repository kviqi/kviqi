import type { TContainerTaskData } from '@/components/containers/types';

type TTaskType = TContainerTaskData['type'];

export const TASK_TYPES: TTaskType[] = ['bug', 'task', 'idea', 'notes'];

export const TASK_TYPE_LABELS: Record<TTaskType, string> = {
    task: 'Task',
    bug: 'Bug',
    idea: 'Idea',
    notes: 'Notes',
};
