import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    bulkDestroy as bulkDestroyTasks,
    bulkUpdate as bulkUpdateTasks,
} from '@/actions/App/Http/Controllers/Web/TaskController';
import { capitalize } from '@/components/containers/task-priority-options';
import type { TTaskSelectionContainerMode } from '@/components/containers/task-selection-container-picker';
import { useTaskSelection } from '@/components/containers/task-selection-context';
import { TASK_TYPE_LABELS } from '@/components/containers/task-type-options';
import type {
    TContainerTaskData,
    TSidebarContainerData,
    TStatusData,
} from '@/components/containers/types';
import { taskListVisitOptions } from '@/lib/container-task-board-query';
import { plural } from '@/lib/plural';

type TBulkUpdateTasksData = App.Actions.Task.Data.BulkUpdateTasksData;
type TBulkChange = Omit<
    TBulkUpdateTasksData,
    'container_public_id' | 'task_public_ids'
>;
type TTag = TContainerTaskData['tags'][number];

/** The most tasks one bulk change takes; `BulkDeleteTasksData::MAX_TASKS`. */
export const MAX_BULK_TASKS = 200;

export interface IBulkTaskActions {
    isProcessing: boolean;
    setStatus(status: TStatusData): void;
    setType(type: TContainerTaskData['type']): void;
    /** Gives someone to every selected task, or takes them off every one. */
    setAssignee(person: { email: string; name: string }, assign: boolean): void;
    /** `null` clears the due date. */
    setDueDate(dueDate: string | null): void;
    setPriority(priority: TContainerTaskData['priority']): void;
    setTag(tag: TTag, add: boolean): void;
    setPoints(points: number | null): void;
    /** Moves the tasks to another list, or also adds them there. */
    toContainer(
        mode: TTaskSelectionContainerMode,
        target: TSidebarContainerData,
    ): void;
    deleteTasks(onDeleted?: () => void): void;
}

/**
 * Every change the selection bar makes, through the bulk task endpoints.
 * Each one works on the list's selected tasks, in the list's container, and
 * says how it went in a toast. Moving and deleting clear the selection,
 * since those tasks leave the list.
 */
export function useBulkTaskActions(
    containerPublicId: string,
): IBulkTaskActions {
    const { selectedTasks, clear } = useTaskSelection();
    const [isProcessing, setIsProcessing] = useState(false);
    const tasks = plural(selectedTasks.length, 'task');

    const visit = (
        method: 'patch' | 'delete',
        change: TBulkChange | null,
        messages: { success: string; error: string },
        onSuccess?: () => void,
    ): void => {
        const endpoint =
            method === 'patch' ? bulkUpdateTasks() : bulkDestroyTasks();

        router.visit(endpoint, {
            method,
            data: {
                container_public_id: containerPublicId,
                task_public_ids: selectedTasks.map((task) => task.public_id),
                ...change,
            },
            ...taskListVisitOptions({
                ...messages,
                onSuccess,
                onFinish: () => setIsProcessing(false),
            }),
            onStart: () => setIsProcessing(true),
            // Nothing changed when a task wasn't allowed; the error names it.
            onError: (errors) => {
                toast.error(
                    errors.task_public_ids ??
                        Object.values(errors)[0] ??
                        messages.error,
                );
            },
        });
    };

    const update = (
        change: TBulkChange,
        success: string,
        onSuccess?: () => void,
    ): void =>
        visit(
            'patch',
            change,
            { success, error: `Could not change ${tasks}` },
            onSuccess,
        );

    return {
        isProcessing,
        setStatus: (status) =>
            update(
                { change: 'status', status_key: status.key },
                `Moved ${tasks} to ${status.name}`,
            ),
        setType: (type) =>
            update(
                { change: 'type', type },
                `Set ${tasks} to ${TASK_TYPE_LABELS[type]}`,
            ),
        setAssignee: (person, assign) =>
            update(
                assign
                    ? {
                          change: 'assignees',
                          add_assignee_emails: [person.email],
                      }
                    : {
                          change: 'assignees',
                          remove_assignee_emails: [person.email],
                      },
                assign
                    ? `Assigned ${person.name} to ${tasks}`
                    : `Unassigned ${person.name} from ${tasks}`,
            ),
        setDueDate: (dueDate) =>
            update(
                { change: 'due_date', due_date: dueDate },
                dueDate === null
                    ? `Cleared the due date on ${tasks}`
                    : `Set the due date on ${tasks}`,
            ),
        setPriority: (priority) =>
            update(
                { change: 'priority', priority },
                priority === null
                    ? `Cleared the priority on ${tasks}`
                    : `Set ${tasks} to ${capitalize(priority)} priority`,
            ),
        setTag: (tag, add) =>
            update(
                add
                    ? { change: 'tags', add_tag_public_ids: [tag.public_id] }
                    : {
                          change: 'tags',
                          remove_tag_public_ids: [tag.public_id],
                      },
                add
                    ? `Tagged ${tasks} ${tag.name}`
                    : `Removed ${tag.name} from ${tasks}`,
            ),
        setPoints: (points) =>
            update(
                { change: 'points', points },
                points === null
                    ? `Cleared the points on ${tasks}`
                    : `Set ${tasks} to ${points} points`,
            ),
        toContainer: (mode, target) =>
            mode === 'move'
                ? update(
                      {
                          change: 'move',
                          target_container_public_id: target.public_id,
                      },
                      `Moved ${tasks} to ${target.name}`,
                      clear,
                  )
                : update(
                      {
                          change: 'add_to_container',
                          target_container_public_id: target.public_id,
                      },
                      `Added ${tasks} to ${target.name}`,
                  ),
        deleteTasks: (onDeleted) =>
            visit(
                'delete',
                null,
                {
                    success: `Deleted ${tasks}`,
                    error: `Could not delete ${tasks}`,
                },
                () => {
                    clear();
                    onDeleted?.();
                },
            ),
    };
}
