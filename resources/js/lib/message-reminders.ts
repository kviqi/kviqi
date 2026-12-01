export type TRemindPreset =
    | 'in20Minutes'
    | 'in1Hour'
    | 'tomorrow'
    | 'nextMonday';

/** What a todo's reminder is set to: none, a preset, or a date and time you pick. */
export type TTodoRemindChoice = 'none' | 'custom' | TRemindPreset;

/** The time "tomorrow" and "next Monday" reminders go off. */
const MORNING_TIME = '07:30';
const [MORNING_HOUR, MORNING_MINUTE] = MORNING_TIME.split(':').map(Number);

/** Presets that go off at `MORNING_TIME`, so the dialog's select names the time. */
const MORNING_PRESETS: ReadonlySet<TRemindPreset> = new Set([
    'tomorrow',
    'nextMonday',
]);

export interface IRemindPresetOption {
    preset: TRemindPreset;
    /** As the "Remind me later" menu says it. */
    label: string;
    /** As the todo dialog's reminder select says it: with the time for a morning preset. */
    longLabel: string;
}

export const REMIND_PRESETS: IRemindPresetOption[] = (
    [
        { preset: 'in20Minutes', label: 'In 20 minutes' },
        { preset: 'in1Hour', label: 'In 1 hour' },
        { preset: 'tomorrow', label: 'Tomorrow' },
        { preset: 'nextMonday', label: 'Next Monday' },
    ] as const
).map(({ preset, label }) => ({
    preset,
    label,
    longLabel: MORNING_PRESETS.has(preset)
        ? `${label} at ${MORNING_TIME}`
        : label,
}));

function atMorning(date: Date, daysAhead: number): Date {
    const morning = new Date(date);
    morning.setDate(morning.getDate() + daysAhead);
    morning.setHours(MORNING_HOUR, MORNING_MINUTE, 0, 0);

    return morning;
}

/**
 * When a preset reminder goes off, from `now`. Next Monday is a week away
 * when today is Monday.
 */
export function remindPresetDate(
    preset: TRemindPreset,
    now: Date = new Date(),
): Date {
    switch (preset) {
        case 'in20Minutes':
            return new Date(now.getTime() + 20 * 60_000);
        case 'in1Hour':
            return new Date(now.getTime() + 60 * 60_000);
        case 'tomorrow':
            return atMorning(now, 1);
        case 'nextMonday':
            return atMorning(now, (8 - now.getDay()) % 7 || 7);
    }
}

/** The clock time a preset goes off, shown beside it in the menu. */
export function remindPresetHint(preset: TRemindPreset): string {
    return remindPresetDate(preset).toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });
}

/** "13 Nov, 07:30", for the toast after a reminder is set. */
export function formatReminder(date: Date): string {
    return date.toLocaleString(undefined, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

/**
 * The `remind_at` to send for a choice. A picked `datetime-local` value is
 * read as local time; an unreadable one goes as typed, for the server to reject.
 */
export function remindChoiceValue(
    choice: TTodoRemindChoice,
    customValue: string,
): string | null {
    if (choice === 'none') {
        return null;
    }

    if (choice === 'custom') {
        const date = new Date(customValue);

        return Number.isNaN(date.getTime()) ? customValue : date.toISOString();
    }

    return remindPresetDate(choice).toISOString();
}
