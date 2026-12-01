import { InlineCreateTask } from '@/components/containers/inline-create-task';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import type { TContainerTaskData } from '@/components/containers/types';

export interface ITaskDraftRowProps {
    containerPublicId: string;
    statusKey: string;
    /** The status's tasks, so the new one can be found after it is created. */
    tasks: TContainerTaskData[];
    draft: ITaskDraftControl;
    onOpenTask(task: TContainerTaskData): void;
    variant: 'list' | 'board';
    visibleColumns?: TTaskListColumnKey[];
}

/**
 * The inline "new task" row or card, shown in the status being added to. The
 * created task opens right away.
 */
export function TaskDraftRow({
    containerPublicId,
    statusKey,
    tasks,
    draft,
    onOpenTask,
    variant,
    visibleColumns,
}: ITaskDraftRowProps) {
    if (draft.statusKey !== statusKey) {
        return null;
    }

    const cancelDraft = (): void => draft.onStatusKeyChange(null);

    return (
        <InlineCreateTask
            containerPublicId={containerPublicId}
            statusKey={statusKey}
            existingTaskIds={tasks.map((task) => task.public_id)}
            visibleColumns={visibleColumns}
            variant={variant}
            onCancel={cancelDraft}
            onCreated={(task) => {
                cancelDraft();
                onOpenTask(task);
            }}
        />
    );
}
