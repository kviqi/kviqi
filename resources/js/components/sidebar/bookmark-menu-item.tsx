import { Bookmark, BookmarkMinus } from 'lucide-react';
import {
    DropdownMenuCheckboxItem,
    DropdownMenuItem,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu';
import { useBookmark, useProjectTabBookmarks } from '@/hooks/use-bookmark';
import type { IProjectTabBookmark, TBookmarkKind } from '@/hooks/use-bookmark';

export interface IBookmarkMenuItemProps {
    kind: TBookmarkKind;
    targetPublicId: string;
    /** Said in place of "Bookmark", such as "Bookmark the latest sprint". */
    label?: string;
}

/** "Bookmark" or "Remove bookmark" in a dropdown or right-click menu. */
export function BookmarkMenuItem({
    kind,
    targetPublicId,
    label = 'Bookmark',
}: IBookmarkMenuItemProps) {
    const { isBookmarked, toggle } = useBookmark(kind, targetPublicId);

    return (
        <DropdownMenuItem onSelect={toggle}>
            {isBookmarked ? (
                <BookmarkMinus aria-hidden />
            ) : (
                <Bookmark aria-hidden />
            )}
            {isBookmarked ? 'Remove bookmark' : label}
        </DropdownMenuItem>
    );
}

export interface IProjectBookmarkMenuItemsProps {
    projectPublicId: string;
}

export interface IProjectBookmarkCheckboxItemsProps {
    tabs: IProjectTabBookmark[];
}

/**
 * A project's tabs to bookmark, each ticked when bookmarked. Picking one
 * adds or removes its bookmark and leaves the menu open, so several tabs
 * can be bookmarked in a row.
 */
export function ProjectBookmarkCheckboxItems({
    tabs,
}: IProjectBookmarkCheckboxItemsProps) {
    return (
        <>
            {tabs.map((tab) => (
                <DropdownMenuCheckboxItem
                    key={tab.tab ?? 'overview'}
                    checked={tab.isBookmarked}
                    onSelect={(event) => {
                        event.preventDefault();
                        tab.toggle();
                    }}
                >
                    {tab.label}
                </DropdownMenuCheckboxItem>
            ))}
        </>
    );
}

/** "Bookmark" in a project's menu, opening its tabs to bookmark. */
export function ProjectBookmarkMenuItem({
    projectPublicId,
}: IProjectBookmarkMenuItemsProps) {
    const { tabs } = useProjectTabBookmarks(projectPublicId);

    return (
        <DropdownMenuSub>
            <DropdownMenuSubTrigger>
                <Bookmark aria-hidden />
                Bookmark
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent className="w-44">
                <ProjectBookmarkCheckboxItems tabs={tabs} />
            </DropdownMenuSubContent>
        </DropdownMenuSub>
    );
}
