import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    buildTaskUpdatePayload,
    resolveTaskUpdateTimeEstimateMinutes,
} from '@/components/containers/build-task-update-payload';
import type { ITaskSheetFormState } from '@/components/containers/build-task-update-payload';
import type { TContainerTaskData } from '@/components/containers/types';
import { taskListVisitOptions } from '@/lib/container-task-board-query';
import {
    destroy as destroyTask,
    promoteFromBacklog,
    update as updateTask,
} from '@/routes/tasks';
import { move as moveTaskContainer } from '@/routes/tasks/container';
import { change as changeSecondaryStatus } from '@/routes/tasks/secondary-containers/status';

/** Moving a task changes the container's task count and the sidebar's containers. */
const MOVE_RELOADS = ['container', 'sidebar.containers'];

function firstError(
    errors: Record<string, string | string[]>,
    keys: string[],
    fallback: string,
): string {
    const message = keys.map((key) => errors[key]).find(Boolean) ?? fallback;

    return Array.isArray(message) ? message[0] : message;
}

/**
 * The task sheet's save, move, add-to-sprint and delete actions, with their
 * busy states.
 */
export function useTaskDetailActions(
    task: TContainerTaskData,
    containerPublicId: string,
    onClose: () => void,
) {
    const [isSaving, setIsSaving] = useState(false);
    const [isMoving, setIsMoving] = useState(false);
    const [isPromoting, setIsPromoting] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const save = (
        form: ITaskSheetFormState,
        initialForm: ITaskSheetFormState,
    ): void => {
        const timeEstimateMinutes = resolveTaskUpdateTimeEstimateMinutes(form);

        if (timeEstimateMinutes === 'invalid') {
            toast.error('Invalid time estimate. Try 4 days, 1 week, or 6.');

            return;
        }

        const shouldPatchSecondaryStatus =
            !task.is_main_container && form.statusKey !== initialForm.statusKey;
        const payload = buildTaskUpdatePayload(form, initialForm, {
            includeStatusKey: task.is_main_container,
            timeEstimateMinutes,
        });
        const hasFieldChanges = Object.keys(payload).length > 0;

        if (!hasFieldChanges && !shouldPatchSecondaryStatus) {
            onClose();

            return;
        }

        setIsSaving(true);

        let isPatchingStatus = false;

        const patchSecondaryStatus = (): void => {
            isPatchingStatus = true;
            router.visit(
                changeSecondaryStatus({
                    task: task.public_id,
                    container: containerPublicId,
                }),
                {
                    method: 'patch',
                    data: { status_key: form.statusKey },
                    ...taskListVisitOptions({
                        success: 'Task updated',
                        error: 'Could not update task status',
                        onSuccess: onClose,
                        onFinish: () => setIsSaving(false),
                    }),
                },
            );
        };

        if (!hasFieldChanges) {
            patchSecondaryStatus();

            return;
        }

        router.put(
            updateTask.url({ task: task.public_id }),
            payload,
            taskListVisitOptions({
                success: shouldPatchSecondaryStatus
                    ? undefined
                    : 'Task updated',
                error: 'Could not update task',
                onSuccess: shouldPatchSecondaryStatus
                    ? patchSecondaryStatus
                    : onClose,
                onFinish: () => {
                    // The status patch that follows the save clears it instead.
                    if (!isPatchingStatus) {
                        setIsSaving(false);
                    }
                },
            }),
        );
    };

    const move = (targetContainerPublicId: string): void => {
        setIsMoving(true);

        router.patch(
            moveTaskContainer.url({ task: task.public_id }),
            { container_public_id: targetContainerPublicId },
            {
                ...taskListVisitOptions({
                    success: 'Task moved',
                    error: 'Could not move task',
                    alsoReload: MOVE_RELOADS,
                    onSuccess: onClose,
                    onFinish: () => setIsMoving(false),
                }),
                onError: (errors) => {
                    toast.error(
                        firstError(
                            errors,
                            ['container_public_id', 'task'],
                            'Could not move task',
                        ),
                    );
                },
            },
        );
    };

    const promoteToSprint = (target: App.Enums.PromoteBacklogTarget): void => {
        setIsPromoting(true);

        router.post(
            promoteFromBacklog.url({ task: task.public_id }),
            { target },
            {
                ...taskListVisitOptions({
                    success:
                        target === 'current'
                            ? 'Task added to current sprint'
                            : 'Task added to upcoming sprint',
                    error: 'Could not add task to sprint',
                    alsoReload: MOVE_RELOADS,
                    onSuccess: onClose,
                    onFinish: () => setIsPromoting(false),
                }),
                onError: (errors) => {
                    toast.error(
                        firstError(
                            errors,
                            ['target', 'task'],
                            'Could not add task to sprint',
                        ),
                    );
                },
            },
        );
    };

    const remove = (): void => {
        const noun = task.is_subtask ? 'Subtask' : 'Task';
        setIsDeleting(true);

        router.delete(
            destroyTask.url({ task: task.public_id }),
            taskListVisitOptions({
                success: `${noun} deleted`,
                error: `Could not delete ${noun.toLowerCase()}`,
                alsoReload: ['container'],
                onSuccess: onClose,
                onFinish: () => setIsDeleting(false),
            }),
        );
    };

    return {
        isSaving,
        isMoving,
        isPromoting,
        isDeleting,
        save,
        move,
        promoteToSprint,
        remove,
    };
}
