import { formatMonthDay, parseDateOnly } from '@/lib/dates';

export const TODO_EMPTY_PHRASES = [
    'No todos — go relax',
    'Take a chill pill',
    'Go touch grass',
    'Inbox zero — enjoy it',
    'Nothing due — make some coffee',
] as const;

export type TTodoEmptyPhrase = (typeof TODO_EMPTY_PHRASES)[number];

export function pickTodoEmptyPhrase(): TTodoEmptyPhrase {
    const index = Math.floor(Math.random() * TODO_EMPTY_PHRASES.length);

    return TODO_EMPTY_PHRASES[index] ?? TODO_EMPTY_PHRASES[0];
}

export function toDateInputValue(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    return value.slice(0, 10);
}

export function toDateTimeLocalValue(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const pad = (part: number): string => String(part).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export function formatTodoDateHint(
    value: string | null | undefined,
): string | null {
    if (!value) {
        return null;
    }

    if (Number.isNaN(parseDateOnly(value).getTime())) {
        return null;
    }

    return formatMonthDay(value);
}

export function formatTodoRemindAtHint(
    value: string | null | undefined,
): string | null {
    if (!value) {
        return null;
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return null;
    }

    const absolute = date.toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });

    const diffMs = date.getTime() - Date.now();

    if (diffMs <= 0) {
        return absolute;
    }

    const relative = new Intl.RelativeTimeFormat(undefined, {
        numeric: 'auto',
    });
    const diffMinutes = Math.round(diffMs / 60_000);

    if (diffMinutes < 60) {
        return `${absolute} (${relative.format(diffMinutes, 'minute')})`;
    }

    const diffHours = Math.round(diffMinutes / 60);

    if (diffHours < 48) {
        return `${absolute} (${relative.format(diffHours, 'hour')})`;
    }

    const diffDays = Math.round(diffHours / 24);

    if (diffDays < 14) {
        return `${absolute} (${relative.format(diffDays, 'day')})`;
    }

    return absolute;
}
