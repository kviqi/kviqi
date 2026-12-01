import { Bookmark } from 'lucide-react';
import { forwardRef } from 'react';
import type { ComponentProps } from 'react';
import { ProjectBookmarkCheckboxItems } from '@/components/sidebar/bookmark-menu-item';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useBookmark, useProjectTabBookmarks } from '@/hooks/use-bookmark';
import type { TBookmarkKind } from '@/hooks/use-bookmark';
import { cn } from '@/lib/utils';

export interface IBookmarkToggleProps {
    kind: TBookmarkKind;
    targetPublicId: string;
}

interface IBookmarkButtonProps extends ComponentProps<typeof Button> {
    isBookmarked: boolean;
    isBusy: boolean;
}

const BookmarkButton = forwardRef<HTMLButtonElement, IBookmarkButtonProps>(
    function BookmarkButton({ isBookmarked, isBusy, ...props }, ref) {
        return (
            <Button
                ref={ref}
                type="button"
                variant="ghost"
                size="icon"
                aria-label="Bookmark"
                aria-busy={isBusy || undefined}
                title="Bookmark"
                className="size-11 shrink-0 rounded-lg md:size-9"
                {...props}
            >
                <Bookmark
                    aria-hidden
                    className={cn(isBookmarked && 'fill-current')}
                />
            </Button>
        );
    },
);

/**
 * A bookmark icon button for a page's header: filled when the container or
 * conversation is in the person's bookmarks, and a click adds or removes it.
 * Its name stays "Bookmark"; `aria-pressed` says whether it is on.
 */
export function BookmarkToggle({ kind, targetPublicId }: IBookmarkToggleProps) {
    const { isBookmarked, isBusy, toggle } = useBookmark(kind, targetPublicId);

    return (
        <BookmarkButton
            isBookmarked={isBookmarked}
            isBusy={isBusy}
            aria-pressed={isBookmarked}
            onClick={toggle}
        />
    );
}

export interface IProjectBookmarkToggleProps {
    projectPublicId: string;
}

/**
 * A project's bookmark button: filled when any of its tabs is bookmarked,
 * and a click opens its tabs to pick which to bookmark.
 */
export function ProjectBookmarkToggle({
    projectPublicId,
}: IProjectBookmarkToggleProps) {
    const { tabs, isBookmarked, isBusy } =
        useProjectTabBookmarks(projectPublicId);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <BookmarkButton isBookmarked={isBookmarked} isBusy={isBusy} />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-48">
                <DropdownMenuLabel>Bookmark a tab</DropdownMenuLabel>
                <DropdownMenuSeparator />
                <ProjectBookmarkCheckboxItems tabs={tabs} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
