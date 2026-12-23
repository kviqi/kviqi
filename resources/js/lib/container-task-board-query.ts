import { toast } from 'sonner';
import type { TContainerTaskData } from '@/components/containers/types';

export function unwrapDataList<T>(
    value: T[] | { data: T[] | Record<string, T> } | null | undefined,
): T[] {
    if (!value) {
        return [];
    }

    if (Array.isArray(value)) {
        return value;
    }

    return Array.isArray(value.data) ? value.data : Object.values(value.data);
}

export function normalizeContainerTasks(
    tasks: TContainerTaskData[] | { data: TContainerTaskData[] },
): TContainerTaskData[] {
    return unwrapDataList(tasks);
}

/**
 * The query for the task list. Without `include_done` the container's own
 * default applies, so it is sent only when the choice differs from it.
 */
export function buildContainerTasksQuery(
    includeDone: boolean,
    showDoneByDefault: boolean,
    view?: string,
): { include_done?: string; view?: string } {
    return {
        ...(includeDone !== showDoneByDefault
            ? { include_done: includeDone ? '1' : '0' }
            : {}),
        ...(view ? { view } : {}),
    };
}

export interface ITaskListVisitOptions {
    /** Toast shown when the change is saved. */
    success?: string;
    /** Toast shown when it fails. */
    error: string;
    /** Props to reload besides the tasks and the status totals. */
    alsoReload?: string[];
    onSuccess?(): void;
    onFinish?(): void;
}

/**
 * A task change on the list, board or sheet: it keeps the page and scroll,
 * reloads the tasks and the status totals (a saved view's filters can change
 * those too), and says how it went in a toast.
 */
export function taskListVisitOptions({
    success,
    error,
    alsoReload = [],
    onSuccess,
    onFinish,
}: ITaskListVisitOptions) {
    return {
        preserveScroll: true,
        preserveState: true,
        only: ['tasks', 'status_summaries', ...alsoReload],
        onSuccess: (): void => {
            if (success) {
                toast.success(success);
            }

            onSuccess?.();
        },
        onError: (): void => {
            toast.error(error);
        },
        onFinish: (): void => onFinish?.(),
    };
}
