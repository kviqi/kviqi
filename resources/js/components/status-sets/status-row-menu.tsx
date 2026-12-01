import { MoreHorizontal, Pencil, Trash2 } from 'lucide-react';
import { useRef } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface IStatusRowMenuProps {
    statusName: string;
    onRename(): void;
    onDelete(): void;
}

/**
 * The "…" menu at the end of a status row. It is not modal, so the name
 * field that Rename opens keeps the focus once the menu closes.
 */
export function StatusRowMenu({
    statusName,
    onRename,
    onDelete,
}: IStatusRowMenuProps) {
    const isRenaming = useRef(false);

    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label={`More for ${statusName}`}
                    className="flex size-11 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none data-[state=open]:bg-muted md:size-7"
                >
                    <MoreHorizontal className="size-4" aria-hidden />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="w-40"
                onCloseAutoFocus={(event) => {
                    if (isRenaming.current) {
                        isRenaming.current = false;
                        event.preventDefault();
                    }
                }}
            >
                <DropdownMenuItem
                    onSelect={() => {
                        isRenaming.current = true;
                        onRename();
                    }}
                >
                    <Pencil aria-hidden />
                    Rename
                </DropdownMenuItem>
                <DropdownMenuItem variant="destructive" onSelect={onDelete}>
                    <Trash2 aria-hidden />
                    Delete
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
