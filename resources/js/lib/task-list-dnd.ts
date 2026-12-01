import { arrayMove } from '@dnd-kit/sortable';
import type {
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';

export const TASK_STATUS_DROPPABLE_PREFIX = 'status:';

export type TTasksByStatusKey = Record<string, TContainerTaskData[]>;

export function statusDroppableId(statusKey: string): string {
    return `${TASK_STATUS_DROPPABLE_PREFIX}${statusKey}`;
}

export function parseStatusDroppableId(id: string | number): string | null {
    const idString = String(id);

    if (!idString.startsWith(TASK_STATUS_DROPPABLE_PREFIX)) {
        return null;
    }

    return idString
        .slice(TASK_STATUS_DROPPABLE_PREFIX.length)
        .replace(/:list$/, '');
}

export function buildTasksByStatus(
    tasks: TContainerTaskData[],
    statusKeys: string[],
): TTasksByStatusKey {
    const grouped = Object.fromEntries(
        statusKeys.map((key) => [key, [] as TContainerTaskData[]]),
    );

    for (const task of tasks) {
        const statusKey = task.viewed_status.key;

        if (!grouped[statusKey]) {
            grouped[statusKey] = [];
        }

        grouped[statusKey].push(task);
    }

    return grouped;
}

export function sortableTaskIds(tasks: TContainerTaskData[]): string[] {
    return tasks
        .filter((task) => !task.is_subtask)
        .map((task) => task.public_id);
}

export function findStatusContainingTask(
    tasksByStatus: TTasksByStatusKey,
    taskPublicId: string,
): string | null {
    for (const [statusKey, statusTasks] of Object.entries(tasksByStatus)) {
        if (statusTasks.some((task) => task.public_id === taskPublicId)) {
            return statusKey;
        }
    }

    return null;
}

export function withUpdatedViewedStatus(
    task: TContainerTaskData,
    status: TStatusData,
): TContainerTaskData {
    return {
        ...task,
        viewed_status: status,
    };
}

export function moveTaskInTasksByStatus(
    tasksByStatus: TTasksByStatusKey,
    activeId: string,
    overId: string,
    statusesByKey: Record<string, TStatusData>,
): TTasksByStatusKey | null {
    const activeStatusKey = findStatusContainingTask(tasksByStatus, activeId);

    if (!activeStatusKey) {
        return null;
    }

    const overStatusKey =
        parseStatusDroppableId(overId) ??
        findStatusContainingTask(tasksByStatus, overId);

    if (!overStatusKey) {
        return null;
    }

    if (activeStatusKey === overStatusKey) {
        const statusTasks = tasksByStatus[activeStatusKey] ?? [];
        const sortableTasks = statusTasks.filter((task) => !task.is_subtask);
        const activeIndex = sortableTasks.findIndex(
            (task) => task.public_id === activeId,
        );
        const overIndex = sortableTasks.findIndex(
            (task) => task.public_id === overId,
        );

        if (
            activeIndex === -1 ||
            overIndex === -1 ||
            activeIndex === overIndex
        ) {
            return null;
        }

        const reorderedSortableTasks = arrayMove(
            sortableTasks,
            activeIndex,
            overIndex,
        );
        const reorderedStatusTasks = mergeSortableTasksWithSubtasks(
            statusTasks,
            reorderedSortableTasks,
        );

        return {
            ...tasksByStatus,
            [activeStatusKey]: reorderedStatusTasks,
        };
    }

    const activeTasks = [...(tasksByStatus[activeStatusKey] ?? [])];
    const overTasks = [...(tasksByStatus[overStatusKey] ?? [])];
    const activeIndex = activeTasks.findIndex(
        (task) => task.public_id === activeId,
    );

    if (activeIndex === -1) {
        return null;
    }

    const [movedTask] = activeTasks.splice(activeIndex, 1);
    const targetStatus = statusesByKey[overStatusKey];

    if (!targetStatus) {
        return null;
    }

    const updatedTask = withUpdatedViewedStatus(movedTask, targetStatus);
    const overSortableTasks = overTasks.filter((task) => !task.is_subtask);

    let insertIndex = overSortableTasks.length;

    if (!parseStatusDroppableId(overId)) {
        const overIndex = overSortableTasks.findIndex(
            (task) => task.public_id === overId,
        );

        if (overIndex !== -1) {
            insertIndex = overIndex;
        }
    }

    overSortableTasks.splice(insertIndex, 0, updatedTask);

    return {
        ...tasksByStatus,
        [activeStatusKey]: activeTasks,
        [overStatusKey]: mergeSortableTasksWithSubtasks(
            overTasks,
            overSortableTasks,
        ),
    };
}

function mergeSortableTasksWithSubtasks(
    originalTasks: TContainerTaskData[],
    sortableTasks: TContainerTaskData[],
): TContainerTaskData[] {
    const subtasks = originalTasks.filter((task) => task.is_subtask);

    return [...sortableTasks, ...subtasks];
}

/**
 * The public id of the row just above a task among its status's rows: null
 * when the task is first, undefined when the task isn't in that status.
 */
export function findTaskAboveInStatus(
    tasksByStatus: TTasksByStatusKey,
    taskPublicId: string,
    statusKey: string,
): string | null | undefined {
    const sortableTasks = (tasksByStatus[statusKey] ?? []).filter(
        (task) => !task.is_subtask,
    );
    const index = sortableTasks.findIndex(
        (task) => task.public_id === taskPublicId,
    );

    if (index === -1) {
        return undefined;
    }

    return sortableTasks[index - 1]?.public_id ?? null;
}
