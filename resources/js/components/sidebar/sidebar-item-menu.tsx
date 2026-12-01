import { MoreHorizontal } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenuAction } from '@/components/ui/sidebar';

export interface ISidebarItemMenuProps {
    /** The item's name, for the button's label. */
    name: string;
    open: boolean;
    onOpenChange(open: boolean): void;
    children: ReactNode;
}

/**
 * The "…" button on a place in the dark panel, centred on its row and shown
 * on hover (always on phones), and the menu it opens.
 */
export function SidebarItemMenu({
    name,
    open,
    onOpenChange,
    children,
}: ISidebarItemMenuProps) {
    return (
        <DropdownMenu open={open} onOpenChange={onOpenChange}>
            <DropdownMenuTrigger asChild>
                <SidebarMenuAction
                    showOnHover
                    aria-label={`More for ${name}`}
                    className="top-1/2 w-8 -translate-y-1/2 md:w-5"
                >
                    <MoreHorizontal />
                </SidebarMenuAction>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-44">
                {children}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
