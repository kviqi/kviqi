import { dueGroupOf } from '@/lib/due-groups';

type TDashboardAssignedTask =
    App.Actions.Dashboard.Data.DashboardAssignedTaskData;

const NUMBER_WORDS = [
    'none',
    'one',
    'two',
    'three',
    'four',
    'five',
    'six',
    'seven',
    'eight',
    'nine',
    'ten',
];

function countWord(count: number): string {
    return NUMBER_WORDS[count] ?? String(count);
}

function capitalize(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}

/** "Good morning", "Good afternoon" or "Good evening" by the browser's clock. */
export function greetingFor(now: Date | null): string {
    if (now === null) {
        return 'Hello';
    }

    const hour = now.getHours();

    if (hour < 12) {
        return 'Good morning';
    }

    return hour < 18 ? 'Good afternoon' : 'Good evening';
}

/**
 * "7 tasks are yours. One is overdue and two are due today." `total` counts
 * every assigned task, beyond the soonest ones Home lists. The second
 * sentence needs the browser's today, so it waits for hydration.
 */
export function homeSummary(
    tasks: TDashboardAssignedTask[],
    total: number,
    now: Date | null,
): string {
    if (total === 0) {
        return 'No active tasks are assigned to you.';
    }

    const intro =
        total === 1 ? '1 task is yours.' : `${total} tasks are yours.`;

    if (now === null) {
        return intro;
    }

    const groups = tasks.map((task) => dueGroupOf(task.due_date, now));
    const overdue = groups.filter((group) => group === 'overdue').length;
    const today = groups.filter((group) => group === 'today').length;
    const parts = [
        overdue > 0
            ? `${countWord(overdue)} ${overdue === 1 ? 'is' : 'are'} overdue`
            : null,
        today > 0
            ? `${countWord(today)} ${today === 1 ? 'is' : 'are'} due today`
            : null,
    ].filter((part): part is string => part !== null);

    return parts.length === 0
        ? `${intro} Nothing is due today.`
        : `${intro} ${capitalize(parts.join(' and '))}.`;
}
