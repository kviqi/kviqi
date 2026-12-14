import { Link, usePage } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import { ContainerDot } from '@/components/containers/container-dot';
import { ContainerSettingsMenuItems } from '@/components/containers/container-settings-menu';
import type { TSidebarContainerData } from '@/components/containers/types';
import { sidebarPanelItemClass } from '@/components/sidebar/sidebar-panel-link';
import { SidebarPanelMenuItem } from '@/components/sidebar/sidebar-panel-menu-item';
import { SidebarMenuItem } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { isGuest } from '@/lib/can-manage-stack';
import { show as showContainer } from '@/routes/containers';

export interface ISidebarContainerNavItemProps {
    container: TSidebarContainerData;
}

/**
 * A project, sprint or backlog in the navy panel. Backlogs get an inbox
 * icon, the rest their color dot. Right-click opens the settings menu.
 */
export function SidebarContainerNavItem({
    container,
}: ISidebarContainerNavItemProps) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const href = showContainer(container.public_id);
    const isActive = isCurrentOrParentUrl(href);
    const isBacklog = container.sprint_series_role === 'backlog';
    const guest = isGuest(usePage().props.auth.user);

    const link = (
        <Link
            href={href}
            prefetch
            aria-current={isActive ? 'page' : undefined}
            className={sidebarPanelItemClass(isActive, true)}
        >
            {isBacklog ? (
                <Inbox
                    className="size-4 shrink-0"
                    strokeWidth={1.8}
                    aria-hidden
                />
            ) : (
                <ContainerDot
                    publicId={container.public_id}
                    className="mx-[3.5px]"
                />
            )}
            <span className="min-w-0 flex-1 truncate">{container.name}</span>
        </Link>
    );

    // Guests can't change containers, so they get no settings menu.
    if (guest) {
        return <SidebarMenuItem>{link}</SidebarMenuItem>;
    }

    return (
        <SidebarPanelMenuItem
            name={container.name}
            menuItems={
                <ContainerSettingsMenuItems
                    publicId={container.public_id}
                    isProject={container.type === 'project'}
                />
            }
        >
            {link}
        </SidebarPanelMenuItem>
    );
}
