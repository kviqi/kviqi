import { formatShortDate } from '@/lib/dates';

const MINUTE_MS = 60_000;
const HOUR_MS = 3_600_000;
const DAY_MS = 86_400_000;

export function formatRelativeTime(
    isoTimestamp: string,
    now = new Date(),
): string {
    const date = new Date(isoTimestamp);
    const diffMs = now.getTime() - date.getTime();

    if (Number.isNaN(diffMs) || diffMs < 0) {
        return 'Just now';
    }

    if (diffMs < MINUTE_MS) {
        return 'Just now';
    }

    if (diffMs < HOUR_MS) {
        const minutes = Math.floor(diffMs / MINUTE_MS);

        return `${minutes} minute${minutes === 1 ? '' : 's'} ago`;
    }

    if (diffMs < DAY_MS) {
        const hours = Math.floor(diffMs / HOUR_MS);

        return `${hours} hour${hours === 1 ? '' : 's'} ago`;
    }

    if (diffMs < DAY_MS * 2) {
        return 'Yesterday';
    }

    if (diffMs < DAY_MS * 7) {
        const days = Math.floor(diffMs / DAY_MS);

        return `${days} day${days === 1 ? '' : 's'} ago`;
    }

    return formatShortDate(isoTimestamp, now);
}
