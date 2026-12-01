import type { TStatusData, TStatusType } from '@/components/status-sets/types';

export type TStatusGroups = Record<TStatusType, TStatusData[]>;

/** The four groups, in the order the page shows them. */
export const STATUS_GROUPS: {
    type: TStatusType;
    label: string;
    hint: string;
}[] = [
    { type: 'open', label: 'Not started', hint: 'Waiting to be picked up' },
    { type: 'active', label: 'In motion', hint: 'Work in progress' },
    {
        type: 'done',
        label: 'Done',
        hint: 'Finished, hidden until you show done',
    },
    {
        type: 'closed',
        label: 'Closed',
        hint: 'Stays on the board, out of the numbers',
    },
];

/** The order the server numbers statuses in when it saves a reorder. */
const SORT_ORDER_TYPES: TStatusType[] = ['open', 'active', 'closed', 'done'];

export function groupStatuses(statuses: TStatusData[]): TStatusGroups {
    const groups: TStatusGroups = {
        open: [],
        active: [],
        closed: [],
        done: [],
    };

    [...statuses]
        .sort((left, right) => left.sort_order - right.sort_order)
        .forEach((status) => {
            groups[status.type].push(status);
        });

    return groups;
}

export function withSortOrders(groups: TStatusGroups): TStatusGroups {
    let sortOrder = 0;
    const next: TStatusGroups = { open: [], active: [], closed: [], done: [] };

    for (const type of SORT_ORDER_TYPES) {
        next[type] = groups[type].map((status) => {
            const ordered = { ...status, type, sort_order: sortOrder };
            sortOrder += 1;

            return ordered;
        });
    }

    return next;
}

function findGroup(id: string, groups: TStatusGroups): TStatusType | null {
    const groupType = SORT_ORDER_TYPES.find((type) => id === `group-${type}`);

    if (groupType) {
        return groupType;
    }

    return (
        SORT_ORDER_TYPES.find((type) =>
            groups[type].some((status) => status.key === id),
        ) ?? null
    );
}

/** Moves a status within its group or into another one. */
export function moveStatus(
    groups: TStatusGroups,
    activeId: string,
    overId: string,
): TStatusGroups | null {
    const from = findGroup(activeId, groups);
    const to = findGroup(overId, groups);

    if (!from || !to) {
        return null;
    }

    const source = [...groups[from]];
    const movingIndex = source.findIndex((status) => status.key === activeId);

    if (movingIndex < 0) {
        return null;
    }

    if (from === to) {
        const overIndex = source.findIndex((status) => status.key === overId);

        if (overIndex < 0 || overIndex === movingIndex) {
            return null;
        }

        const [moving] = source.splice(movingIndex, 1);
        source.splice(overIndex, 0, moving);

        return { ...groups, [from]: source };
    }

    const [moving] = source.splice(movingIndex, 1);
    const target = [...groups[to]];
    const overIndex = target.findIndex((status) => status.key === overId);
    target.splice(overIndex === -1 ? target.length : overIndex, 0, {
        ...moving,
        type: to,
    });

    return { ...groups, [from]: source, [to]: target };
}
