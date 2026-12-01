import { isCountedStatus } from '@/components/containers/task-list-format';
import { daysFromToday, formatShortDate } from '@/lib/dates';
import { plural } from '@/lib/plural';

/**
 * "Nov 11 – Nov 24 · 8 days left", or as much of it as the dates allow. Pass
 * `null` for `now` before hydration: the dates then render the same on the
 * server and in the browser, without the days left.
 */
export function sprintScheduleLabel(
    startDate: string | null,
    endDate: string | null,
    now: Date | null,
): string | null {
    const range = [startDate, endDate]
        .filter((value): value is string => value !== null)
        .map((value) => formatShortDate(value, now))
        .join(' – ');
    const timing = now ? sprintTimingLabel(startDate, endDate, now) : null;
    const parts = [range, timing].filter(
        (part) => part !== null && part !== '',
    );

    return parts.length > 0 ? parts.join(' · ') : null;
}

function sprintTimingLabel(
    startDate: string | null,
    endDate: string | null,
    now: Date,
): string | null {
    if (startDate !== null && daysFromToday(startDate, now) > 0) {
        return `Starts in ${plural(daysFromToday(startDate, now), 'day')}`;
    }

    if (endDate === null) {
        return null;
    }

    const daysLeft = daysFromToday(endDate, now);

    if (daysLeft < 0) {
        return 'Ended';
    }

    return daysLeft === 0 ? 'Last day' : `${plural(daysLeft, 'day')} left`;
}

/** Points done and points in total, leaving closed statuses out. */
export function sprintPointTotals(
    statuses: App.Actions.StatusSet.Data.StatusData[],
    summaries: App.Actions.Task.Data.StatusSummaryData[],
): { done: number; total: number } {
    const pointsByKey = new Map(
        summaries.map((summary) => [
            summary.status_key,
            summary.sprint_points_total,
        ]),
    );

    return statuses.reduce(
        (totals, status) => {
            if (!isCountedStatus(status)) {
                return totals;
            }

            const points = pointsByKey.get(status.key) ?? 0;

            return {
                done: totals.done + (status.type === 'done' ? points : 0),
                total: totals.total + points,
            };
        },
        { done: 0, total: 0 },
    );
}
