import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { STACK_SETTINGS_NAV_ITEMS } from '@/components/sidebar/settings-nav-items';
import { SettingsPageFrame } from '@/layouts/settings/settings-page-frame';
import { canManageStack } from '@/lib/can-manage-stack';

export interface IStackSettingsLayoutProps {
    children: ReactNode;
}

export default function StackSettingsLayout({
    children,
}: IStackSettingsLayoutProps) {
    const { auth } = usePage().props;

    return (
        <SettingsPageFrame
            title="Stack settings"
            description="Workspace-wide settings for your organization"
            navItems={canManageStack(auth.user) ? STACK_SETTINGS_NAV_ITEMS : []}
        >
            {children}
        </SettingsPageFrame>
    );
}
