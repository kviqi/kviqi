import { arrayMove } from '@dnd-kit/sortable';
import { router } from '@inertiajs/react';
import { bookmarkVisitOptions } from '@/hooks/use-bookmark';
import type { TBookmarkData } from '@/hooks/use-bookmark';
import { useServerDraft } from '@/hooks/use-server-draft';
import { reorder } from '@/routes/bookmarks';

export interface IUseBookmarkOrderReturn {
    orderedBookmarks: TBookmarkData[];
    moveBookmark(publicId: string, toIndex: number): void;
}

/**
 * The bookmarks in their order, moved at once while the new order saves and
 * put back when it fails.
 */
export function useBookmarkOrder(
    bookmarks: TBookmarkData[],
): IUseBookmarkOrderReturn {
    const serverIds = bookmarks.map((bookmark) => bookmark.public_id);
    const {
        value: ids,
        setDraft,
        clearDraft,
    } = useServerDraft(serverIds.join('|'), serverIds);
    const byId = new Map(
        bookmarks.map((bookmark) => [bookmark.public_id, bookmark]),
    );
    const orderedBookmarks = ids.flatMap((id) => byId.get(id) ?? []);

    const moveBookmark = (publicId: string, toIndex: number): void => {
        const fromIndex = ids.indexOf(publicId);

        if (
            fromIndex === -1 ||
            fromIndex === toIndex ||
            toIndex < 0 ||
            toIndex >= ids.length
        ) {
            return;
        }

        const next = arrayMove(ids, fromIndex, toIndex);

        setDraft(next);
        router.put(
            reorder.url(),
            { bookmark_public_ids: next },
            bookmarkVisitOptions(
                'Order updated',
                'Could not reorder bookmarks',
                clearDraft,
            ),
        );
    };

    return { orderedBookmarks, moveBookmark };
}
