import { ArrowRightLeft, ListPlus } from 'lucide-react';
import { TaskSelectionAssignMenu } from '@/components/containers/task-selection-assign-menu';
import { TaskSelectionBarDivider } from '@/components/containers/task-selection-bar-button';
import { TaskSelectionContainerMenu } from '@/components/containers/task-selection-container-menu';
import { TaskSelectionDueMenu } from '@/components/containers/task-selection-due-menu';
import { TaskSelectionMoreMenu } from '@/components/containers/task-selection-more-menu';
import { TaskSelectionPriorityMenu } from '@/components/containers/task-selection-priority-menu';
import { TaskSelectionStatusMenu } from '@/components/containers/task-selection-status-menu';
import { TaskSelectionTypeMenu } from '@/components/containers/task-selection-type-menu';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import type { IBulkTaskActions } from '@/hooks/use-bulk-task-actions';

/** What the selection bar's actions, the phone bar and its sheet act with. */
export interface ITaskSelectionActionsProps {
    container: TContainerData;
    tasks: TContainerTaskData[];
    actions: IBulkTaskActions;
    onDelete(): void;
    /** More tasks are selected than a bulk change takes; changes are off. */
    isOverLimit?: boolean;
}

export interface ITaskSelectionBarActionsProps extends ITaskSelectionActionsProps {
    /** The wide bar's buttons, or the phone sheet's rows (without More). */
    variant?: 'bar' | 'row';
}

/**
 * The changes from Status to Add to list, then More in the wide bar. Over
 * the bulk limit they are all off, through the fieldset; Ask an agent sits
 * outside it and stays on.
 */
export function TaskSelectionBarActions({
    container,
    tasks,
    actions,
    onDelete,
    isOverLimit = false,
    variant = 'bar',
}: ITaskSelectionBarActionsProps) {
    const isRow = variant === 'row';
    const containerMenu = {
        variant,
        container,
        taskCount: tasks.length,
        actions,
    };

    return (
        <fieldset disabled={isOverLimit} className="contents">
            <TaskSelectionStatusMenu
                variant={variant}
                statuses={container.status_set.statuses}
                tasks={tasks}
                onSelect={actions.setStatus}
            />
            <TaskSelectionTypeMenu
                variant={variant}
                tasks={tasks}
                onSelect={actions.setType}
            />
            <TaskSelectionAssignMenu
                variant={variant}
                tasks={tasks}
                eligibleUsers={container.users}
                onToggle={actions.setAssignee}
            />
            <TaskSelectionDueMenu
                variant={variant}
                label={isRow ? 'Due date' : undefined}
                tasks={tasks}
                onSelect={actions.setDueDate}
            />
            <TaskSelectionPriorityMenu
                variant={variant}
                tasks={tasks}
                onSelect={actions.setPriority}
            />
            {isRow ? null : <TaskSelectionBarDivider />}
            <TaskSelectionContainerMenu
                icon={ArrowRightLeft}
                label={isRow ? 'Move to another list' : 'Move'}
                initialMode="move"
                {...containerMenu}
            />
            <TaskSelectionContainerMenu
                icon={ListPlus}
                label={isRow ? 'Also add to a list' : 'Add to list'}
                initialMode="add"
                {...containerMenu}
            />
            {isRow ? null : (
                <TaskSelectionMoreMenu
                    containerPublicId={container.public_id}
                    tasks={tasks}
                    actions={actions}
                    onDelete={onDelete}
                />
            )}
        </fieldset>
    );
}
