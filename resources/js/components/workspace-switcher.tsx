import { Link, usePage } from '@inertiajs/react';
import { ChevronDown, LayoutGrid, Settings2 } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { canManageStack } from '@/lib/can-manage-stack';
import { dashboard } from '@/routes';
import { index as stackSettingsIndex } from '@/routes/stack-settings';

/** The workspace name at the top of the navy panel, opening the workspace menu. */
export function WorkspaceSwitcher() {
    const page = usePage();
    const cleanup = useMobileNavigation();

    const workspace = page.props.workspace;
    const appName = page.props.name;
    const workspaceName = workspace?.name ?? appName ?? 'Workspace';
    const showStackSettings =
        workspace !== null &&
        workspace !== undefined &&
        canManageStack(page.props.auth.user);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label={`Workspace menu, ${workspaceName}`}
                    className="flex min-h-11 min-w-0 items-center gap-1.5 rounded-[7px] px-1 text-left text-sidebar-strong transition-colors hover:bg-sidebar-hover focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none data-[state=open]:bg-sidebar-hover md:min-h-9"
                >
                    <span className="truncate text-lg leading-tight font-bold">
                        {workspaceName}
                    </span>
                    <ChevronDown
                        className="size-3.5 shrink-0 text-sidebar-muted"
                        strokeWidth={2.4}
                        aria-hidden
                    />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                className="min-w-56 rounded-lg"
                align="start"
                side="bottom"
            >
                <DropdownMenuLabel className="truncate text-xs text-muted-foreground">
                    {workspaceName}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem asChild>
                        <Link
                            className="cursor-pointer"
                            href={dashboard()}
                            prefetch
                            onClick={cleanup}
                        >
                            <LayoutGrid className="mr-2" />
                            Dashboard
                        </Link>
                    </DropdownMenuItem>
                    {showStackSettings ? (
                        <DropdownMenuItem asChild>
                            <Link
                                className="cursor-pointer"
                                href={stackSettingsIndex()}
                                prefetch
                                onClick={cleanup}
                            >
                                <Settings2 className="mr-2" />
                                Stack settings
                            </Link>
                        </DropdownMenuItem>
                    ) : null}
                </DropdownMenuGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
