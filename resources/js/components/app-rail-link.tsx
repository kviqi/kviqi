import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

export interface IAppRailLinkProps {
    href: NonNullable<InertiaLinkProps['href']>;
    /** The accessible name and the tooltip. */
    label: string;
    icon: LucideIcon;
    isActive: boolean;
    /** Shown in the top right corner, such as an unread count. */
    badge?: ReactNode;
}

/** The look of a 44px rail button, shared with the rail's user menu. */
export const RAIL_BUTTON_CLASS =
    'relative flex size-11 shrink-0 items-center justify-center rounded-[10px] text-rail-foreground transition-colors hover:bg-sidebar-hover hover:text-sidebar-strong focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none';

/** One section in the dark rail: an icon with a tooltip. */
export function AppRailLink({
    href,
    label,
    icon: Icon,
    isActive,
    badge,
}: IAppRailLinkProps) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Link
                    href={href}
                    prefetch
                    aria-label={label}
                    aria-current={isActive ? 'page' : undefined}
                    className={cn(
                        RAIL_BUTTON_CLASS,
                        isActive &&
                            'bg-rail-active text-sidebar-strong hover:bg-rail-active',
                    )}
                >
                    <Icon
                        className="size-[22px]"
                        strokeWidth={1.8}
                        aria-hidden
                    />
                    {badge}
                </Link>
            </TooltipTrigger>
            <TooltipContent side="right">{label}</TooltipContent>
        </Tooltip>
    );
}
