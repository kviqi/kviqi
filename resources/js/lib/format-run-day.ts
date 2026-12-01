import { daysFromToday, formatShortDate, localDayOf } from '@/lib/dates';

/**
 * When something happened, by day: Today, Yesterday, a weekday within the
 * last week, or "Nov 9". Before hydration (`now` is null) it is the plain
 * date, so the server and the browser render the same text.
 */
export function formatRunDay(timestamp: string, now: Date | null): string {
    if (now === null) {
        return formatShortDate(timestamp, null);
    }

    const date = new Date(timestamp);
    const days = daysFromToday(localDayOf(date), now);

    if (days === 0) {
        return 'Today';
    }

    if (days === -1) {
        return 'Yesterday';
    }

    if (days < -1 && days > -7) {
        return date.toLocaleDateString(undefined, { weekday: 'short' });
    }

    return formatShortDate(localDayOf(date), now);
}
