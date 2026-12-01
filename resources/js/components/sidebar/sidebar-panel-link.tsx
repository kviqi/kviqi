import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export interface ISidebarPanelLinkProps extends Omit<
    InertiaLinkProps,
    'className' | 'children'
> {
    isActive: boolean;
    /** An icon before the label; use `leading` for anything else. */
    icon?: LucideIcon;
    leading?: ReactNode;
    /** Shown after the label, such as a count or a kind. */
    trailing?: ReactNode;
    children: ReactNode;
}

/**
 * The look of a place in a panel; the current one follows the accent. With
 * a "…" menu, the row keeps room for it on the right.
 */
export function sidebarPanelItemClass(
    isActive: boolean,
    hasMenu = false,
): string {
    return cn(
        'flex min-h-11 w-full items-center gap-2.5 rounded-[7px] px-2.5 py-1.5 text-left text-[15px] transition-colors focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none md:min-h-9',
        hasMenu && 'pr-9 md:pr-8',
        isActive
            ? 'bg-sidebar-primary font-semibold text-sidebar-primary-foreground'
            : 'text-sidebar-foreground hover:bg-sidebar-hover',
    );
}

/** One place in a section panel, marked `aria-current` when it is open. */
export function SidebarPanelLink({
    isActive,
    icon: Icon,
    leading,
    trailing,
    children,
    ...linkProps
}: ISidebarPanelLinkProps) {
    return (
        <Link
            {...linkProps}
            aria-current={isActive ? 'page' : undefined}
            className={sidebarPanelItemClass(isActive)}
        >
            {Icon ? (
                <Icon
                    className="size-4 shrink-0"
                    strokeWidth={1.8}
                    aria-hidden
                />
            ) : (
                leading
            )}
            <span className="min-w-0 flex-1 truncate">{children}</span>
            {trailing}
        </Link>
    );
}
