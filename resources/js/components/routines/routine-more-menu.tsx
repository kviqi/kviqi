import { MoreHorizontal, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface IRoutineMoreMenuProps {
    routineName: string;
    onDelete(): void;
}

/** The "…" menu in a routine's page header. */
export function RoutineMoreMenu({
    routineName,
    onDelete,
}: IRoutineMoreMenuProps) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label={`More for ${routineName}`}
                    className="size-11 md:size-9"
                >
                    <MoreHorizontal aria-hidden />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-44">
                <DropdownMenuItem variant="destructive" onSelect={onDelete}>
                    <Trash2 aria-hidden />
                    Delete routine
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
