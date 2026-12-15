import { router } from '@inertiajs/react';
import { useState } from 'react';
import { findForYouItem } from '@/lib/for-you';
import type { TForYouData, TForYouItem, TForYouView } from '@/lib/for-you';
import { read } from '@/routes/activity/group';

export interface IUseForYouSelectionReturn {
    selectedKey: string | null;
    selected: TForYouItem | null;
    select(key: string): void;
    clear(): void;
}

/**
 * Which row the detail pane shows. Opening a row marks it read, every line
 * about its task, and it stays in the list as read until the person marks it
 * done. When the row leaves the list, nothing is selected.
 */
export function useForYouSelection(
    data: TForYouData,
    view: TForYouView,
): IUseForYouSelectionReturn {
    const [selectedKey, setSelectedKey] = useState<string | null>(null);
    const selected = findForYouItem(data, selectedKey);

    const select = (key: string): void => {
        setSelectedKey(key);

        const item = findForYouItem(data, key);

        if (
            view === 'inbox' &&
            item?.type === 'group' &&
            item.group.unread_count > 0
        ) {
            router.post(
                read.url(item.group.key),
                {},
                {
                    preserveScroll: true,
                    preserveState: true,
                    only: [
                        'for_you',
                        'for_you_counts',
                        'activity_unread_count',
                    ],
                },
            );
        }
    };

    return {
        selectedKey: selected ? selectedKey : null,
        selected,
        select,
        clear: () => setSelectedKey(null),
    };
}
