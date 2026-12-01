import { Link } from '@inertiajs/react';
import {
    BookmarkMenuItem,
    ProjectBookmarkMenuItem,
} from '@/components/sidebar/bookmark-menu-item';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { settings } from '@/routes/containers';
import { deleteMethod, statusSet } from '@/routes/containers/settings';

interface IContainerSettingsMenuItemsProps {
    publicId: string;
    /** A project offers its tabs to bookmark. */
    isProject?: boolean;
}

/**
 * A container's "…" menu in the panel: bookmark it (or a project's tabs), or
 * go to its status set, settings or delete page.
 */
export function ContainerSettingsMenuItems({
    publicId,
    isProject = false,
}: IContainerSettingsMenuItemsProps) {
    return (
        <>
            {isProject ? (
                <ProjectBookmarkMenuItem projectPublicId={publicId} />
            ) : (
                <BookmarkMenuItem kind="container" targetPublicId={publicId} />
            )}
            <DropdownMenuSeparator />
            <DropdownMenuItem asChild>
                <Link href={statusSet(publicId)}>Status set</Link>
            </DropdownMenuItem>
            <DropdownMenuItem asChild>
                <Link href={settings(publicId)}>Settings</Link>
            </DropdownMenuItem>
            <DropdownMenuItem asChild variant="destructive">
                <Link href={deleteMethod(publicId)}>Delete</Link>
            </DropdownMenuItem>
        </>
    );
}
