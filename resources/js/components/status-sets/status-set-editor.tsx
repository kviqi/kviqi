import {
    DndContext,
    KeyboardSensor,
    PointerSensor,
    closestCorners,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type { DragEndEvent } from '@dnd-kit/core';
import { sortableKeyboardCoordinates } from '@dnd-kit/sortable';
import { router } from '@inertiajs/react';
import { useId, useMemo } from 'react';
import { toast } from 'sonner';
import { StatusGroup } from '@/components/status-sets/status-group';
import {
    STATUS_GROUPS,
    groupStatuses,
    moveStatus,
    withSortOrders,
} from '@/components/status-sets/status-groups';
import type { TStatusGroups } from '@/components/status-sets/status-groups';
import type {
    TStatusData,
    TStatusSetData,
} from '@/components/status-sets/types';
import { useServerDraft } from '@/hooks/use-server-draft';
import { reorder } from '@/routes/status-sets/statuses';

export interface IStatusSetEditorProps {
    statusSet: TStatusSetData;
    onDeleteStatus(status: TStatusData): void;
}

/**
 * The four status groups as cards. Drag a status to reorder it, or drop it
 * in another group to change its type.
 */
export function StatusSetEditor({
    statusSet,
    onDeleteStatus,
}: IStatusSetEditorProps) {
    const serverGroups = useMemo(
        () => groupStatuses(statusSet.statuses),
        [statusSet.statuses],
    );
    const serverKey = statusSet.statuses
        .map((status) => `${status.key}:${status.type}:${status.sort_order}`)
        .join('|');
    const {
        value: groups,
        setDraft,
        clearDraft,
    } = useServerDraft(serverKey, serverGroups);
    const dndContextId = useId();
    const firstOpenKey = groups.open[0]?.key ?? null;
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    const persistOrder = (next: TStatusGroups): void => {
        setDraft(withSortOrders(next));
        router.put(
            reorder.url(statusSet.key),
            {
                open: next.open.map((status) => status.key),
                active: next.active.map((status) => status.key),
                closed: next.closed.map((status) => status.key),
                done: next.done.map((status) => status.key),
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['statusSets'],
                onSuccess: () => toast.success('Order updated'),
                onError: (errors) => {
                    clearDraft();
                    const message = Object.values(errors)[0];
                    toast.error(
                        typeof message === 'string'
                            ? message
                            : 'Could not reorder statuses',
                    );
                },
            },
        );
    };

    const handleDragEnd = ({ active, over }: DragEndEvent): void => {
        if (!over) {
            return;
        }

        const next = moveStatus(groups, String(active.id), String(over.id));

        if (next) {
            persistOrder(next);
        }
    };

    return (
        <DndContext
            id={dndContextId}
            sensors={sensors}
            collisionDetection={closestCorners}
            onDragEnd={handleDragEnd}
        >
            <div className="grid content-start gap-4 xl:grid-cols-2">
                {STATUS_GROUPS.map((group) => (
                    <StatusGroup
                        key={group.type}
                        type={group.type}
                        label={group.label}
                        hint={group.hint}
                        statuses={groups[group.type]}
                        statusSetKey={statusSet.key}
                        firstOpenKey={firstOpenKey}
                        onDeleteStatus={onDeleteStatus}
                    />
                ))}
            </div>
        </DndContext>
    );
}
