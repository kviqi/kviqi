import type { ComponentProps, ReactNode } from 'react';
import { useState } from 'react';
import { SidebarItemMenu } from '@/components/sidebar/sidebar-item-menu';
import { SidebarMenuItem } from '@/components/ui/sidebar';

export interface ISidebarPanelMenuItemProps extends ComponentProps<'li'> {
    /** The place's name, for the "…" button's label. */
    name: string;
    /** The items of its "…" menu. */
    menuItems: ReactNode;
    /** The row itself, styled with `sidebarPanelItemClass(isActive, true)`. */
    children: ReactNode;
}

/**
 * A place in the dark panel with a "…" menu, which right-clicking the row
 * opens too.
 */
export function SidebarPanelMenuItem({
    name,
    menuItems,
    children,
    ...itemProps
}: ISidebarPanelMenuItemProps) {
    const [menuOpen, setMenuOpen] = useState(false);

    return (
        <SidebarMenuItem
            onContextMenu={(event) => {
                event.preventDefault();
                event.stopPropagation();
                setMenuOpen(true);
            }}
            {...itemProps}
        >
            {children}
            <SidebarItemMenu
                name={name}
                open={menuOpen}
                onOpenChange={setMenuOpen}
            >
                {menuItems}
            </SidebarItemMenu>
        </SidebarMenuItem>
    );
}
