import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import type { TStatusData } from '@/components/status-sets/types';
import { update as updateStatus } from '@/routes/statuses';

export interface IStatusChanges {
    name?: string;
    color?: string | null;
}

/**
 * Saves a status's new name or color, keeping its place and type. An empty
 * name is refused with a toast, and an unchanged one is not sent. The
 * server stores names in capitals.
 */
export function saveStatusChanges(
    status: TStatusData,
    changes: IStatusChanges,
): void {
    const nextName = (changes.name ?? status.name).trim();

    if (nextName === '') {
        toast.error('Status name is required');

        return;
    }

    const nextColor =
        changes.color === undefined ? status.color : changes.color;

    if (nextName === status.name && nextColor === status.color) {
        return;
    }

    router.put(
        updateStatus.url(status.key),
        {
            name: nextName,
            color: nextColor,
            sort_order: status.sort_order,
            type: status.type,
        },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['statusSets'],
            onSuccess: () => toast.success(`Updated ${nextName}`),
            onError: () => toast.error('Could not update status'),
        },
    );
}
