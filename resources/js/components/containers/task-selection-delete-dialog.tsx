import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import type { TContainerTaskData } from '@/components/containers/types';
import { plural } from '@/lib/plural';

export interface ITaskSelectionDeleteDialogProps {
    open: boolean;
    tasks: TContainerTaskData[];
    isDeleting: boolean;
    onOpenChange(open: boolean): void;
    onConfirm(): void;
}

/** "A, B and 2 more", naming the first two tasks. */
function describeTasks(tasks: TContainerTaskData[]): string {
    const [first, second] = tasks.map((task) => `“${task.title}”`);

    if (tasks.length === 1) {
        return first;
    }

    if (tasks.length === 2) {
        return `${first} and ${second}`;
    }

    return `${first}, ${second} and ${tasks.length - 2} more`;
}

/** Asks before the selected tasks are deleted. */
export function TaskSelectionDeleteDialog({
    open,
    tasks,
    isDeleting,
    onOpenChange,
    onConfirm,
}: ITaskSelectionDeleteDialogProps) {
    const count = plural(tasks.length, 'task');

    return (
        <ConfirmDestructiveDialog
            open={open}
            onOpenChange={onOpenChange}
            title={`Delete ${count}?`}
            description={`${describeTasks(tasks)} will be deleted with their subtasks and comments. This cannot be undone.`}
            confirmLabel={`Delete ${count}`}
            isProcessing={isDeleting}
            onConfirm={onConfirm}
        />
    );
}
