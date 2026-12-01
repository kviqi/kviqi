import { router } from '@inertiajs/react';
import { useState } from 'react';
import { findForYouItem } from '@/lib/for-you';
import type { TForYouData, TForYouItem } from '@/lib/for-you';
import { markRead } from '@/routes/activity';

export interface IUseForYouSelectionReturn {
    selectedKey: string | null;
    selected: TForYouItem | null;
    select(key: string): void;
    clear(): void;
}

/**
 * Which row the detail pane shows. Opening a row marks its line read, which
 * reloads only the list and the counts. When the row leaves the list, say
 * once its todo is done, nothing is selected.
 */
export function useForYouSelection(
    data: TForYouData,
): IUseForYouSelectionReturn {
    const [selectedKey, setSelectedKey] = useState<string | null>(null);
    const selected = findForYouItem(data, selectedKey);

    const select = (key: string): void => {
        setSelectedKey(key);

        const item = findForYouItem(data, key);
        const line = item?.type === 'line' ? item.line : item?.entry.activity;

        if (line && !line.is_read && !line.is_archived) {
            router.post(
                markRead.url(line.id),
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
