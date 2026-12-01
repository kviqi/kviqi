const DAY_MS = 86_400_000;

/**
 * Parses a `YYYY-MM-DD` date as local midnight, so it shows the same calendar
 * day in every timezone. Full timestamps are parsed as they are.
 */
export function parseDateOnly(value: string): Date {
    return new Date(value.includes('T') ? value : `${value}T00:00:00`);
}

/** The browser's `YYYY-MM-DD` day of a timestamp. */
export function localDayOf(value: string | Date): string {
    const date = typeof value === 'string' ? new Date(value) : value;

    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

function startOfDay(date: Date): Date {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

/** Whole days from today to a `YYYY-MM-DD` date; negative when it has passed. */
export function daysFromToday(value: string, now: Date): number {
    return Math.round(
        (parseDateOnly(value).getTime() - startOfDay(now).getTime()) / DAY_MS,
    );
}

/** Whether a date is before today. Never before hydration (`now` is null). */
export function isDueDatePast(value: string, now: Date | null): boolean {
    return now !== null && daysFromToday(value, now) < 0;
}

/** "Nov 24" in the browser's locale, without the year. */
export function formatMonthDay(value: string): string {
    return parseDateOnly(value).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });
}

/**
 * "Nov 24", with the year when it is not this year. Before hydration (`now`
 * is null) it uses a fixed locale and no year, so the server and the browser
 * render the same text.
 */
export function formatShortDate(value: string, now: Date | null): string {
    const date = parseDateOnly(value);

    if (now === null) {
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
        });
    }

    return date.toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined,
    });
}

/**
 * Short due date: Today, Tomorrow, Yesterday, a weekday this week, or
 * "Nov 24". Before hydration it is the plain date.
 */
export function formatTaskDueDate(value: string, now: Date | null): string {
    if (now === null) {
        return formatShortDate(value, null);
    }

    const days = daysFromToday(value, now);

    if (days === 0) {
        return 'Today';
    }

    if (days === 1) {
        return 'Tomorrow';
    }

    if (days === -1) {
        return 'Yesterday';
    }

    if (days > 1 && days < 7) {
        return parseDateOnly(value).toLocaleDateString(undefined, {
            weekday: 'short',
        });
    }

    return formatShortDate(value, now);
}

/**
 * Whether a sprint's end date is before today. Other containers never end,
 * and nothing has ended before hydration (`now` is null).
 */
export function hasSprintEnded(
    container: {
        type: App.Enums.ContainerType;
        end_date: string | null;
    },
    now: Date | null,
): boolean {
    return (
        container.type === 'sprint' &&
        container.end_date !== null &&
        isDueDatePast(container.end_date, now)
    );
}
