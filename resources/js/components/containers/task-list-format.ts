import type {
    TContainerTaskData,
    TStatusData,
    TStatusSummary,
} from '@/components/containers/types';
import { isDueDatePast } from '@/lib/dates';

/** A done or closed status. */
export function isFinishedStatus(status: Pick<TStatusData, 'type'>): boolean {
    return status.type === 'done' || status.type === 'closed';
}

/** Done or closed tasks are shown quieter. */
export function isTaskFinished(task: TContainerTaskData): boolean {
    return isFinishedStatus(task.viewed_status);
}

/** A task that is still open or active after its due date. */
export function isTaskOverdue(
    task: TContainerTaskData,
    now: Date | null,
): boolean {
    return (
        !isTaskFinished(task) &&
        task.due_date !== null &&
        isDueDatePast(task.due_date, now)
    );
}

/** The name of the agent assigned to a task, used for "Scout is working". */
export function workingAgentName(task: TContainerTaskData): string | null {
    return task.assignees.find((assignee) => assignee.is_agent)?.name ?? null;
}

/** Closed statuses don't count toward a container's estimates and points. */
export function isCountedStatus(status: Pick<TStatusData, 'type'>): boolean {
    return status.type !== 'closed';
}

/** "11 h · 13 pts" for a status, leaving out empty parts and closed statuses. */
export function formatStatusTotals(
    status: Pick<TStatusData, 'type'>,
    summary?: TStatusSummary,
): string | null {
    if (!summary || !isCountedStatus(status)) {
        return null;
    }

    const parts: string[] = [];

    if (summary.time_estimate_minutes_total > 0) {
        parts.push(summary.time_estimate_label);
    }

    if (summary.sprint_points_total > 0) {
        parts.push(`${summary.sprint_points_total} pts`);
    }

    return parts.length > 0 ? parts.join(' · ') : null;
}
