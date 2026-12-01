import { localDayOf } from '@/lib/dates';
import { remindPresetDate, remindPresetHint } from '@/lib/message-reminders';
import { toDateTimeLocalValue } from '@/lib/todo-helpers';

export interface IQuickChoice {
    label: string;
    /** The form value it sets; '' for none. */
    value: string;
}

/** How far ahead "Later today" reminds, in hours, on the hour. */
const LATER_TODAY_HOURS = 3;

/** The days a todo can be planned for in one click, in the browser's time. */
export function quickPlanDays(now: Date): IQuickChoice[] {
    return [
        { label: 'Today', value: localDayOf(now) },
        {
            label: 'Tomorrow',
            value: localDayOf(remindPresetDate('tomorrow', now)),
        },
        {
            label: 'Next week',
            value: localDayOf(remindPresetDate('nextMonday', now)),
        },
        { label: 'No date', value: '' },
    ];
}

/** The reminders a todo can be given in one click, as `datetime-local` values. */
export function quickReminders(now: Date): IQuickChoice[] {
    const laterToday = new Date(now);
    laterToday.setHours(now.getHours() + LATER_TODAY_HOURS, 0, 0, 0);

    const isStillToday = laterToday.getDate() === now.getDate();

    return [
        { label: 'Off', value: '' },
        ...(isStillToday
            ? [
                  {
                      label: 'Later today',
                      value: toDateTimeLocalValue(laterToday.toISOString()),
                  },
              ]
            : []),
        {
            label: `Tomorrow ${remindPresetHint('tomorrow')}`,
            value: toDateTimeLocalValue(
                remindPresetDate('tomorrow', now).toISOString(),
            ),
        },
    ];
}
