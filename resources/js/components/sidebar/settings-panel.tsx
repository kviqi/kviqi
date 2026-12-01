import { usePage } from '@inertiajs/react';
import {
    ACCOUNT_SETTINGS_NAV_ITEMS,
    STACK_SETTINGS_NAV_ITEMS,
} from '@/components/sidebar/settings-nav-items';
import { SidebarPanelGroup } from '@/components/sidebar/sidebar-panel-group';
import { SidebarPanelHeader } from '@/components/sidebar/sidebar-panel-header';
import { SidebarPanelLink } from '@/components/sidebar/sidebar-panel-link';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { canManageStack } from '@/lib/can-manage-stack';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

interface ISettingsNavGroupProps {
    title: string;
    items: NavItem[];
}

function SettingsNavGroup({ title, items }: ISettingsNavGroupProps) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <SidebarPanelGroup title={title}>
            {items.map((item) => (
                <li key={toUrl(item.href)}>
                    <SidebarPanelLink
                        href={item.href}
                        prefetch
                        icon={item.icon ?? undefined}
                        isActive={isCurrentOrParentUrl(item.href)}
                    >
                        {item.title}
                    </SidebarPanelLink>
                </li>
            ))}
        </SidebarPanelGroup>
    );
}

/**
 * Settings: your account's pages, and the workspace's stack settings for
 * stack admins.
 */
export function SettingsPanel() {
    const { auth } = usePage().props;

    return (
        <>
            <SidebarPanelHeader title="Settings" />
            <nav
                aria-label="Settings"
                className="min-h-0 flex-1 space-y-4 overflow-y-auto px-2.5 pt-1 pb-4"
            >
                <SettingsNavGroup
                    title="Account"
                    items={ACCOUNT_SETTINGS_NAV_ITEMS}
                />
                {canManageStack(auth.user) ? (
                    <SettingsNavGroup
                        title="Workspace"
                        items={STACK_SETTINGS_NAV_ITEMS}
                    />
                ) : null}
            </nav>
        </>
    );
}
