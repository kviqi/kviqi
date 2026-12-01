import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useSidebarData } from '@/hooks/use-sidebar-data';
import { PROJECT_BOOKMARK_TABS } from '@/lib/bookmark-tabs';
import { destroy, store } from '@/routes/bookmarks';

export type TBookmarkData = App.Actions.Bookmark.Data.BookmarkData;
export type TBookmarkKind = App.Enums.BookmarkKind;
export type TBookmarkTab = App.Enums.BookmarkTab;

/**
 * Bookmark changes reload only the sidebar's bookmarks, keeping the page and
 * its scroll as they are, and say how it went in a toast.
 */
export function bookmarkVisitOptions(
    successMessage: string,
    failureMessage: string,
    onFinish?: () => void,
) {
    return {
        preserveScroll: true,
        preserveState: true,
        only: ['sidebar.bookmarks'],
        onSuccess: () => {
            toast.success(successMessage);
        },
        onError: (errors: Record<string, string>) => {
            toast.error(Object.values(errors)[0] ?? failureMessage);
        },
        onFinish: () => onFinish?.(),
    };
}

function addBookmark(
    kind: TBookmarkKind,
    targetPublicId: string,
    tab: TBookmarkTab | null,
    onFinish?: () => void,
): void {
    router.post(
        store.url(),
        { kind, target_public_id: targetPublicId, tab },
        bookmarkVisitOptions(
            'Bookmarked',
            'Could not add the bookmark',
            onFinish,
        ),
    );
}

export function removeBookmark(
    bookmark: TBookmarkData,
    onFinish?: () => void,
): void {
    router.delete(
        destroy.url(bookmark.public_id),
        bookmarkVisitOptions(
            'Bookmark removed',
            'Could not remove the bookmark',
            onFinish,
        ),
    );
}

function findBookmark(
    bookmarks: TBookmarkData[],
    kind: TBookmarkKind,
    targetPublicId: string,
    tab: TBookmarkTab | null,
): TBookmarkData | null {
    return (
        bookmarks.find(
            (candidate) =>
                candidate.kind === kind &&
                candidate.target_public_id === targetPublicId &&
                (candidate.tab ?? null) === tab,
        ) ?? null
    );
}

export interface IUseBookmarkReturn {
    isBookmarked: boolean;
    isBusy: boolean;
    toggle(): void;
}

/**
 * Whether a container, sprint series or conversation is bookmarked (on one of
 * a project's tabs, when given), and a toggle for it.
 */
export function useBookmark(
    kind: TBookmarkKind,
    targetPublicId: string,
    tab: TBookmarkTab | null = null,
): IUseBookmarkReturn {
    const { bookmarks } = useSidebarData();
    const [isBusy, setIsBusy] = useState(false);
    const bookmark = findBookmark(bookmarks, kind, targetPublicId, tab);

    const toggle = (): void => {
        if (isBusy) {
            return;
        }

        setIsBusy(true);
        const finish = (): void => setIsBusy(false);

        if (bookmark) {
            removeBookmark(bookmark, finish);
        } else {
            addBookmark(kind, targetPublicId, tab, finish);
        }
    };

    return { isBookmarked: bookmark !== null, isBusy, toggle };
}

export interface IProjectTabBookmark {
    tab: TBookmarkTab | null;
    label: string;
    isBookmarked: boolean;
    toggle(): void;
}

export interface IUseProjectTabBookmarksReturn {
    tabs: IProjectTabBookmark[];
    /** Whether any of the project's tabs is bookmarked. */
    isBookmarked: boolean;
    isBusy: boolean;
}

/** Each of a project's tabs, whether it is bookmarked, and a toggle for it. */
export function useProjectTabBookmarks(
    projectPublicId: string,
): IUseProjectTabBookmarksReturn {
    const { bookmarks } = useSidebarData();
    const [isBusy, setIsBusy] = useState(false);

    const tabs = PROJECT_BOOKMARK_TABS.map(
        ({ tab, label }): IProjectTabBookmark => {
            const bookmark = findBookmark(
                bookmarks,
                'container',
                projectPublicId,
                tab,
            );

            return {
                tab,
                label,
                isBookmarked: bookmark !== null,
                toggle: () => {
                    if (isBusy) {
                        return;
                    }

                    setIsBusy(true);
                    const finish = (): void => setIsBusy(false);

                    if (bookmark) {
                        removeBookmark(bookmark, finish);
                    } else {
                        addBookmark('container', projectPublicId, tab, finish);
                    }
                },
            };
        },
    );

    return {
        tabs,
        isBookmarked: tabs.some((tab) => tab.isBookmarked),
        isBusy,
    };
}
