import { MoreHorizontal, Plus } from 'lucide-react';
import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface ISidebarPanelGroupAction {
    /** The accessible name and tooltip, such as "Browse channels". */
    label: string;
    onClick(): void;
}

export interface ISidebarPanelGroupProps {
    title: string;
    /** A "+" beside the title, such as "New chat". */
    action?: ISidebarPanelGroupAction;
    /** The items of the group's own "…" menu, which right-clicking its title opens too. */
    menuItems?: ReactNode;
    /** Said in place of the list, when given. */
    emptyText?: string | null;
    /** The group's places, each in an `<li>`. */
    children?: ReactNode;
}

const headerButtonClass =
    'flex size-11 items-center justify-center rounded-[5px] text-sidebar-muted transition-colors hover:bg-sidebar-hover hover:text-sidebar-strong focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none md:mt-1 md:size-[22px]';

/** A labelled group of places in a section panel. */
export function SidebarPanelGroup({
    title,
    action,
    menuItems,
    emptyText,
    children,
}: ISidebarPanelGroupProps) {
    const headingId = useId();
    const [menuOpen, setMenuOpen] = useState(false);

    return (
        <section aria-labelledby={headingId} className="space-y-0.5">
            <div
                className="group/panel-group flex items-center justify-between gap-2 pr-0.5"
                onContextMenu={
                    menuItems
                        ? (event) => {
                              event.preventDefault();
                              event.stopPropagation();
                              setMenuOpen(true);
                          }
                        : undefined
                }
            >
                <h3
                    id={headingId}
                    className="min-w-0 truncate px-2 pt-2 pb-1 text-[13px] font-semibold text-sidebar-muted"
                >
                    {title}
                </h3>
                {menuItems ? (
                    <DropdownMenu open={menuOpen} onOpenChange={setMenuOpen}>
                        <DropdownMenuTrigger asChild>
                            <button
                                type="button"
                                aria-label={`More for ${title}`}
                                className={`${headerButtonClass} md:opacity-0 md:group-hover/panel-group:opacity-100 md:focus-visible:opacity-100 md:data-[state=open]:opacity-100`}
                            >
                                <MoreHorizontal
                                    className="size-4"
                                    aria-hidden
                                />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" className="w-56">
                            {menuItems}
                        </DropdownMenuContent>
                    </DropdownMenu>
                ) : null}
                {action ? (
                    <button
                        type="button"
                        onClick={action.onClick}
                        aria-label={action.label}
                        title={action.label}
                        className={headerButtonClass}
                    >
                        <Plus className="size-4" strokeWidth={2} aria-hidden />
                    </button>
                ) : null}
            </div>
            {emptyText ? (
                <p className="px-2 py-1 text-[13px] leading-snug text-sidebar-muted">
                    {emptyText}
                </p>
            ) : (
                <ul className="space-y-0.5">{children}</ul>
            )}
        </section>
    );
}
