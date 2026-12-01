import {
    DndContext,
    PointerSensor,
    closestCenter,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type { DragEndEvent } from '@dnd-kit/core';
import {
    SortableContext,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { useId } from 'react';
import { SidebarBookmarkItem } from '@/components/sidebar/sidebar-bookmark-item';
import { useBookmarkOrder } from '@/hooks/use-bookmark-order';
import { useSidebarData } from '@/hooks/use-sidebar-data';

/**
 * The person's bookmarks, at the top of the panel above every section. It
 * takes at most a fifth of the height and scrolls on its own past that, and
 * it hides when nothing is bookmarked.
 */
export function SidebarBookmarks() {
    const { bookmarks } = useSidebarData();
    const { orderedBookmarks, moveBookmark } = useBookmarkOrder(bookmarks);
    const headingId = useId();
    const dndContextId = useId();
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
    );

    if (orderedBookmarks.length === 0) {
        return null;
    }

    const ids = orderedBookmarks.map((bookmark) => bookmark.public_id);

    const handleDragEnd = ({ active, over }: DragEndEvent): void => {
        if (over && active.id !== over.id) {
            moveBookmark(String(active.id), ids.indexOf(String(over.id)));
        }
    };

    return (
        <section
            aria-labelledby={headingId}
            className="flex max-h-[20svh] shrink-0 flex-col border-b border-sidebar-border px-2.5 pt-2.5 pb-2"
        >
            <h2
                id={headingId}
                className="shrink-0 px-2 pb-1 text-[13px] font-semibold text-sidebar-muted"
            >
                Bookmarks
            </h2>
            <DndContext
                id={dndContextId}
                sensors={sensors}
                collisionDetection={closestCenter}
                onDragEnd={handleDragEnd}
            >
                <SortableContext
                    items={ids}
                    strategy={verticalListSortingStrategy}
                >
                    <ul className="-mx-1 min-h-0 space-y-0.5 overflow-y-auto px-1 py-0.5">
                        {orderedBookmarks.map((bookmark, index) => (
                            <SidebarBookmarkItem
                                key={bookmark.public_id}
                                bookmark={bookmark}
                                index={index}
                                count={orderedBookmarks.length}
                                onMove={moveBookmark}
                            />
                        ))}
                    </ul>
                </SortableContext>
            </DndContext>
        </section>
    );
}
