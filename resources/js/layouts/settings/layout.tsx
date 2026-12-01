import type { ReactNode } from 'react';
import { ACCOUNT_SETTINGS_NAV_ITEMS } from '@/components/sidebar/settings-nav-items';
import { SettingsPageFrame } from '@/layouts/settings/settings-page-frame';

export interface ISettingsLayoutProps {
    children: ReactNode;
}

export default function SettingsLayout({ children }: ISettingsLayoutProps) {
    return (
        <SettingsPageFrame
            title="Settings"
            description="Manage your profile and account settings"
            navItems={ACCOUNT_SETTINGS_NAV_ITEMS}
        >
            {children}
        </SettingsPageFrame>
    );
}
