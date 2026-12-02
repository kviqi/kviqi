import { createInertiaApp } from '@inertiajs/react';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import ContainerSettingsLayout from '@/layouts/containers/settings-layout';
import SettingsLayout from '@/layouts/settings/layout';
import StackSettingsLayout from '@/layouts/stack-settings/layout';
import { pageTitle, withApp } from '@/lib/inertia-app';

createInertiaApp({
    title: pageTitle,
    layout: (name) => {
        switch (true) {
            // The public pages: the front page and the changelog, with no app sidebar.
            case name === 'welcome':
            case name === 'changelog':
                return null;
            case name.startsWith('auth/'):
            case name.startsWith('onboarding/'):
            case name.startsWith('device/'):
            case name.startsWith('oauth/'):
                return AuthLayout;
            case name.startsWith('containers/settings'):
                return [AppLayout, ContainerSettingsLayout];
            case name.startsWith('stack-settings/'):
                return [AppLayout, StackSettingsLayout];
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp,
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
