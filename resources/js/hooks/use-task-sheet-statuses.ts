import type {
    TContainerData,
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { useContainerStatuses } from '@/hooks/use-container-statuses';

/**
 * The statuses a task can take in the sheet: the viewed container's own set,
 * or the set of the container it was opened through when that is another one.
 */
export function useTaskSheetStatuses(
    task: TContainerTaskData,
    container: TContainerData,
): TStatusData[] {
    const isViewedThroughOtherContainer =
        task.viewed_container.public_id !== container.public_id;
    const viewedContainerStatuses = useContainerStatuses(
        isViewedThroughOtherContainer && !task.viewed_container.is_hidden
            ? task.viewed_container.public_id
            : null,
    );

    return isViewedThroughOtherContainer
        ? (viewedContainerStatuses ?? [task.viewed_status])
        : container.status_set.statuses;
}
