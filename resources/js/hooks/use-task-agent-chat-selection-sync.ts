import { useEffect, useEffectEvent, useRef } from 'react';
import { useOptionalTaskSelection } from '@/components/containers/task-selection-context';
import type { TContainerTaskData } from '@/components/containers/types';

/**
 * Calls `onSelect` with the tasks selected in the list since the last call,
 * and with those already selected when it starts. Unselecting calls nothing.
 * Does nothing where tasks can't be selected.
 */
export function useTaskAgentChatSelectionSync(
    onSelect: (tasks: TContainerTaskData[]) => void,
): void {
    const selectedTasks = useOptionalTaskSelection()?.selectedTasks;
    const seenIdsRef = useRef<ReadonlySet<string>>(new Set());
    const handleSelect = useEffectEvent(onSelect);

    useEffect(() => {
        if (!selectedTasks) {
            return;
        }

        const seenIds = seenIdsRef.current;
        const newlySelected = selectedTasks.filter(
            (task) => !seenIds.has(task.public_id),
        );
        seenIdsRef.current = new Set(
            selectedTasks.map((task) => task.public_id),
        );

        if (newlySelected.length > 0) {
            handleSelect(newlySelected);
        }
    }, [selectedTasks]);
}
