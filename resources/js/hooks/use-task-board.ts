import { useCallback, useMemo, useState } from 'react';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusSummary,
} from '@/components/containers/types';
import { useTaskListDnd } from '@/hooks/use-task-list-dnd';

interface IUseTaskBoardOptions {
    container: TContainerData;
    tasks: TContainerTaskData[];
    statusSummaries: TStatusSummary[];
    includeDone: boolean;
}

/**
 * What the list and the board share: the statuses shown (done ones only with
 * "Show done"), each status's totals, drag and drop, and the opened task.
 */
export function useTaskBoard({
    container,
    tasks,
    statusSummaries,
    includeDone,
}: IUseTaskBoardOptions) {
    const [openedTask, setOpenedTask] = useState<TContainerTaskData | null>(
        null,
    );
    const statuses = useMemo(
        () =>
            includeDone
                ? container.status_set.statuses
                : container.status_set.statuses.filter(
                      (status) => status.type !== 'done',
                  ),
        [container.status_set.statuses, includeDone],
    );
    const summaryByKey = useMemo(
        () =>
            new Map(
                statusSummaries.map((summary) => [summary.status_key, summary]),
            ),
        [statusSummaries],
    );
    const dnd = useTaskListDnd({
        tasks,
        statuses,
        containerPublicId: container.public_id,
    });
    const closeTask = useCallback((): void => setOpenedTask(null), []);

    return {
        statuses,
        summaryByKey,
        dnd,
        /** The opened task as it is now, so the sheet follows live updates. */
        selectedTask:
            tasks.find((task) => task.public_id === openedTask?.public_id) ??
            openedTask,
        openTask: setOpenedTask,
        closeTask,
    };
}

export type TTaskBoard = ReturnType<typeof useTaskBoard>;
