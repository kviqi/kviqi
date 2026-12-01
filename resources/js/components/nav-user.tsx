import { usePage } from '@inertiajs/react';
import { RAIL_BUTTON_CLASS } from '@/components/app-rail-link';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { UserAvatar } from '@/components/user-avatar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useIsMobile } from '@/hooks/use-mobile';
import { cn } from '@/lib/utils';

/** The signed-in user's avatar at the bottom of the rail, opening the account menu. */
export function NavUser() {
    const { auth } = usePage().props;
    const isMobile = useIsMobile();

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <Tooltip>
                <TooltipTrigger asChild>
                    <DropdownMenuTrigger asChild>
                        <button
                            type="button"
                            aria-label={`Account menu for ${auth.user.name}`}
                            className={cn(RAIL_BUTTON_CLASS, 'mt-1.5')}
                            data-test="sidebar-menu-button"
                        >
                            <UserAvatar
                                user={auth.user}
                                avatarUrl={auth.user.avatar}
                                variant="tile"
                                className="size-9 rounded-[9px] text-sm"
                            />
                        </button>
                    </DropdownMenuTrigger>
                </TooltipTrigger>
                <TooltipContent side="right">Account</TooltipContent>
            </Tooltip>
            <DropdownMenuContent
                className="min-w-56 rounded-lg"
                align="end"
                side={isMobile ? 'top' : 'right'}
                sideOffset={8}
            >
                <UserMenuContent user={auth.user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
