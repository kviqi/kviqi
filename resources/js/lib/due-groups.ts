import { daysFromToday } from '@/lib/dates';

/** When something is due, as the Home and Todos lists group it. */
type TDueGroup = 'overdue' | 'today' | 'week' | 'later' | 'none';

const DUE_GROUP_LABELS: Record<TDueGroup, string> = {
    overdue: 'Overdue',
    today: 'Today',
    week: 'This week',
    later: 'Later',
    none: 'No date',
};

const DUE_GROUP_ORDER: TDueGroup[] = [
    'overdue',
    'today',
    'week',
    'later',
    'none',
];

/** Days left in this week after today; the week ends on Sunday. */
function daysLeftInWeek(now: Date): number {
    return (7 - now.getDay()) % 7;
}

/** The group for a `YYYY-MM-DD` date, from today in the browser. */
export function dueGroupOf(value: string | null, now: Date): TDueGroup {
    if (value === null) {
        return 'none';
    }

    const days = daysFromToday(value, now);

    if (days < 0) {
        return 'overdue';
    }

    if (days === 0) {
        return 'today';
    }

    return days <= daysLeftInWeek(now) ? 'week' : 'later';
}

export interface IDueGroup<TItem> {
    group: TDueGroup;
    label: string;
    items: TItem[];
}

export interface IGroupByDueOptions {
    /** The group for items without a date; "No date" unless set. */
    undatedAs?: TDueGroup;
}

/**
 * Items in their due groups, in group order, keeping each item's order.
 * Empty groups are left out.
 */
export function groupByDue<TItem>(
    items: TItem[],
    dueOf: (item: TItem) => string | null,
    now: Date,
    { undatedAs = 'none' }: IGroupByDueOptions = {},
): IDueGroup<TItem>[] {
    const buckets = new Map<TDueGroup, TItem[]>();

    for (const item of items) {
        const due = dueOf(item);
        const group = due === null ? undatedAs : dueGroupOf(due, now);
        buckets.set(group, [...(buckets.get(group) ?? []), item]);
    }

    return DUE_GROUP_ORDER.filter((group) => buckets.has(group)).map(
        (group) => ({
            group,
            label: DUE_GROUP_LABELS[group],
            items: buckets.get(group) ?? [],
        }),
    );
}
