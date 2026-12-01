import {
    show as showContainer,
    tasks as containerTasks,
} from '@/routes/containers';
import { show as containerAsk } from '@/routes/containers/ask';
import { show as containerChat } from '@/routes/containers/channel';
import { index as containerFiles } from '@/routes/containers/files';
import { index as containerNotes } from '@/routes/containers/notes';
import { show as showConversation } from '@/routes/inbox';

type TBookmarkData = App.Actions.Bookmark.Data.BookmarkData;
type TBookmarkTab = App.Enums.BookmarkTab;

export interface IProjectBookmarkTab {
    /** Null is the project's own page, its overview. */
    tab: TBookmarkTab | null;
    label: string;
}

/** A project's tabs a bookmark can open, in the order the project shows them. */
export const PROJECT_BOOKMARK_TABS: IProjectBookmarkTab[] = [
    { tab: null, label: 'Overview' },
    { tab: 'tasks', label: 'Tasks' },
    { tab: 'notes', label: 'Notice board' },
    { tab: 'chat', label: 'Chat' },
    { tab: 'files', label: 'Files' },
    { tab: 'ask', label: 'Ask' },
];

/** The name of a bookmarked tab, or null for the target's own page. */
export function bookmarkTabLabel(tab: TBookmarkTab | null): string | null {
    if (tab === null) {
        return null;
    }

    return (
        PROJECT_BOOKMARK_TABS.find((item) => item.tab === tab)?.label ?? null
    );
}

function containerTabUrl(publicId: string, tab: TBookmarkTab | null): string {
    switch (tab) {
        case 'tasks':
            return containerTasks.url(publicId);
        case 'notes':
            return containerNotes.url(publicId);
        case 'chat':
            return containerChat.url(publicId);
        case 'files':
            return containerFiles.url(publicId);
        case 'ask':
            return containerAsk.url(publicId);
        default:
            return showContainer.url(publicId);
    }
}

/**
 * Where a bookmark goes: a conversation, a container's page or one of a
 * project's tabs, or the latest sprint of a sprint series.
 */
export function bookmarkHref(bookmark: TBookmarkData): string {
    if (bookmark.kind === 'conversation') {
        return showConversation.url(bookmark.target_public_id);
    }

    return containerTabUrl(
        bookmark.container_public_id ?? bookmark.target_public_id,
        bookmark.tab ?? null,
    );
}
