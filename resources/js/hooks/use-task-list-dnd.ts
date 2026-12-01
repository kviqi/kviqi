import {
    KeyboardSensor,
    PointerSensor,
    closestCorners,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type {
    DragEndEvent,
    DragOverEvent,
    DragStartEvent,
} from '@dnd-kit/core';
import { sortableKeyboardCoordinates } from '@dnd-kit/sortable';
import { router } from '@inertiajs/react';
import { useCallback, useMemo, useRef, useState } from 'react';
import type {
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { taskListVisitOptions } from '@/lib/container-task-board-query';
import {
    buildTasksByStatus,
    findStatusContainingTask,
    findTaskAboveInStatus,
    moveTaskInTasksByStatus,
} from '@/lib/task-list-dnd';
import type { TTasksByStatusKey } from '@/lib/task-list-dnd';
import { reorder as reorderMainTask } from '@/routes/tasks/position';
import { reorder as reorderSecondaryTask } from '@/routes/tasks/secondary-containers/position';

interface IUseTaskListDndOptions {
    tasks: TContainerTaskData[];
    statuses: TStatusData[];
    containerPublicId: string;
}

export function useTaskListDnd({
    tasks,
    statuses,
    containerPublicId,
}: IUseTaskListDndOptions) {
    const statusKeys = useMemo(
        () => statuses.map((status) => status.key),
        [statuses],
    );
    const statusesByKey = useMemo(
        () =>
            Object.fromEntries(statuses.map((status) => [status.key, status])),
        [statuses],
    );
    const serverTasksByStatus = useMemo(
        () => buildTasksByStatus(tasks, statusKeys),
        [tasks, statusKeys],
    );

    const [dragTasksByStatus, setDragTasksByStatus] =
        useState<TTasksByStatusKey | null>(null);
    const dragTasksByStatusRef = useRef<TTasksByStatusKey | null>(null);
    const [activeTaskId, setActiveTaskId] = useState<string | null>(null);
    const [isPersisting, setIsPersisting] = useState(false);

    const tasksByStatus = dragTasksByStatus ?? serverTasksByStatus;

    const sensors = useSensors(
        useSensor(PointerSensor, {
            activationConstraint: {
                distance: 6,
            },
        }),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    const activeTask = useMemo(() => {
        if (!activeTaskId) {
            return null;
        }

        return tasks.find((task) => task.public_id === activeTaskId) ?? null;
    }, [activeTaskId, tasks]);

    const clearDragState = useCallback((): void => {
        dragTasksByStatusRef.current = null;
        setDragTasksByStatus(null);
    }, []);

    const handleDragStart = useCallback(
        (event: DragStartEvent): void => {
            const nextTasksByStatus = buildTasksByStatus(tasks, statusKeys);

            dragTasksByStatusRef.current = nextTasksByStatus;
            setDragTasksByStatus(nextTasksByStatus);
            setActiveTaskId(String(event.active.id));
        },
        [tasks, statusKeys],
    );

    const handleDragOver = useCallback(
        (event: DragOverEvent): void => {
            const { active, over } = event;

            if (!over) {
                return;
            }

            const activeId = String(active.id);
            const overId = String(over.id);

            setDragTasksByStatus((currentTasksByStatus) => {
                const baseTasksByStatus =
                    currentTasksByStatus ?? serverTasksByStatus;
                const nextTasksByStatus = moveTaskInTasksByStatus(
                    baseTasksByStatus,
                    activeId,
                    overId,
                    statusesByKey,
                );

                if (nextTasksByStatus) {
                    dragTasksByStatusRef.current = nextTasksByStatus;
                }

                return nextTasksByStatus ?? currentTasksByStatus;
            });
        },
        [serverTasksByStatus, statusesByKey],
    );

    const handleDragCancel = useCallback((): void => {
        setActiveTaskId(null);
        clearDragState();
    }, [clearDragState]);

    const handleDragEnd = useCallback(
        (event: DragEndEvent): void => {
            const { active, over } = event;
            const draggedTaskId = String(active.id);

            setActiveTaskId(null);

            if (!over) {
                clearDragState();

                return;
            }

            const originalTask = tasks.find(
                (task) => task.public_id === draggedTaskId,
            );

            if (!originalTask) {
                clearDragState();

                return;
            }

            const currentTasksByStatus =
                dragTasksByStatusRef.current ?? serverTasksByStatus;
            const targetStatusKey = findStatusContainingTask(
                currentTasksByStatus,
                draggedTaskId,
            );

            if (!targetStatusKey) {
                clearDragState();

                return;
            }

            const targetAfterPublicId = findTaskAboveInStatus(
                currentTasksByStatus,
                draggedTaskId,
                targetStatusKey,
            );

            if (targetAfterPublicId === undefined) {
                clearDragState();

                return;
            }

            const originalStatusKey = originalTask.viewed_status.key;
            const originalAfterPublicId = findTaskAboveInStatus(
                serverTasksByStatus,
                draggedTaskId,
                originalStatusKey,
            );

            if (
                originalStatusKey === targetStatusKey &&
                originalAfterPublicId === targetAfterPublicId
            ) {
                clearDragState();

                return;
            }

            const endpoint = originalTask.is_main_container
                ? reorderMainTask({ task: draggedTaskId })
                : reorderSecondaryTask({
                      task: draggedTaskId,
                      container: containerPublicId,
                  });

            setIsPersisting(true);

            router.visit(endpoint, {
                method: 'patch',
                data: {
                    after_public_id: targetAfterPublicId,
                    status_key:
                        targetStatusKey !== originalStatusKey
                            ? targetStatusKey
                            : null,
                },
                ...taskListVisitOptions({
                    error: 'Could not update task order',
                    onFinish: () => {
                        setIsPersisting(false);
                        clearDragState();
                    },
                }),
            });
        },
        [clearDragState, containerPublicId, serverTasksByStatus, tasks],
    );

    return {
        tasksByStatus,
        activeTask,
        sensors,
        collisionDetection: closestCorners,
        handleDragStart,
        handleDragOver,
        handleDragEnd,
        handleDragCancel,
        isPersisting,
    };
}
