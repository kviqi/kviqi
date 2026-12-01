import { usePage } from '@inertiajs/react';
import type {
    TNavigationStatusSetData,
    TSidebarContainerData,
} from '@/components/containers/types';
import type { TBookmarkData } from '@/hooks/use-bookmark';

export interface ISidebarData {
    containers: TSidebarContainerData[];
    statusSets: TNavigationStatusSetData[];
    bookmarks: TBookmarkData[];
}

/** The containers, status sets and bookmarks the app shares with every page for the sidebar. */
export function useSidebarData(): ISidebarData {
    const { sidebar } = usePage<{
        sidebar?: {
            containers?: TSidebarContainerData[];
            status_sets?: TNavigationStatusSetData[];
            bookmarks?: TBookmarkData[] | null;
        };
    }>().props;

    return {
        containers: sidebar?.containers ?? [],
        statusSets: sidebar?.status_sets ?? [],
        bookmarks: sidebar?.bookmarks ?? [],
    };
}
