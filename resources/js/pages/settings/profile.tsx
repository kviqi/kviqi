import { Head } from '@inertiajs/react';
import DeleteUser from '@/components/delete-user';
import { AppearanceCard } from '@/components/settings/appearance-card';
import { ProfileDetailsForm } from '@/components/settings/profile-details-form';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit } from '@/routes/profile';

export interface IProfilePageProps {
    mustVerifyEmail: boolean;
    status?: string;
}

export default function Profile({
    mustVerifyEmail,
    status,
}: IProfilePageProps) {
    return (
        <>
            <Head title="Profile settings" />

            <SettingsPageHeader
                title="Profile"
                description="Your name and email, and how kviqi looks for you"
            />

            <ProfileDetailsForm
                mustVerifyEmail={mustVerifyEmail}
                status={status}
            />

            <AppearanceCard showAllSettingsLink />

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
