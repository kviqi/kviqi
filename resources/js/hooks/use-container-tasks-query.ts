import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { buildContainerTasksQuery } from '@/lib/container-task-board-query';
import { tasks as containerTasks } from '@/routes/containers';

const RELOADED_PROPS = [
    'tasks',
    'status_summaries',
    'saved_view',
    'include_done',
];

/**
 * Reloads the task props for "Show done" and the saved view, keeping the rest
 * of the URL's query, such as the chat open in the panel (`?chat=`).
 */
function reloadTasks(
    containerPublicId: string,
    includeDone: boolean,
    showDoneByDefault: boolean,
    savedViewId: string | undefined,
): void {
    router.get(
        containerTasks(containerPublicId, {
            mergeQuery: {
                include_done: null,
                view: null,
                ...buildContainerTasksQuery(
                    includeDone,
                    showDoneByDefault,
                    savedViewId,
                ),
            },
        }),
        {},
        { preserveScroll: true, preserveState: true, only: RELOADED_PROPS },
    );
}

/**
 * Keeps the `view` query in step with the chosen saved view, and returns a
 * setter for "Show done" that reloads only the task props.
 */
export function useContainerTasksQuery(
    containerPublicId: string,
    includeDone: boolean,
    showDoneByDefault: boolean,
    savedViewId: string | undefined,
): (showDone: boolean) => void {
    useEffect(() => {
        const currentView =
            new URLSearchParams(window.location.search).get('view') ||
            undefined;

        if (currentView === savedViewId) {
            return;
        }

        reloadTasks(
            containerPublicId,
            includeDone,
            showDoneByDefault,
            savedViewId,
        );
    }, [containerPublicId, includeDone, showDoneByDefault, savedViewId]);

    return (showDone: boolean): void =>
        reloadTasks(
            containerPublicId,
            showDone,
            showDoneByDefault,
            savedViewId,
        );
}
