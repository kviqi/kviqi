import { useState } from 'react';
import type { TSidebarContainerData } from '@/components/containers/types';
import { useSidebarData } from '@/hooks/use-sidebar-data';
import { orderContainersByLastUsed } from '@/lib/message-task';

/**
 * The containers you can add a task to, from the sidebar, the one you last
 * made a task from a message in first. The order is read once, so it holds
 * still while the dialog is open.
 */
export function useTaskContainerChoices(): TSidebarContainerData[] {
    const { containers: sidebarContainers } = useSidebarData();
    const [containers] = useState(() =>
        orderContainersByLastUsed(sidebarContainers),
    );

    return containers;
}
