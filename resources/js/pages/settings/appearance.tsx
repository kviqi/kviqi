import { Head } from '@inertiajs/react';
import { AppearanceCard } from '@/components/settings/appearance-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editAppearance } from '@/routes/appearance';

export default function Appearance() {
    return (
        <>
            <Head title="Appearance settings" />

            <SettingsPageHeader
                title="Appearance"
                description="How kviqi looks for you on this device"
            />

            <AppearanceCard />
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [
        {
            title: 'Appearance settings',
            href: editAppearance(),
        },
    ],
};
