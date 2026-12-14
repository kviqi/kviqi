import { Head } from '@inertiajs/react';
import { storePersonal } from '@/actions/App/Http/Controllers/Web/ExportController';
import DeleteUser from '@/components/delete-user';
import { AppearanceCard } from '@/components/settings/appearance-card';
import { ExportPanel } from '@/components/settings/export-panel';
import { ProfileDetailsForm } from '@/components/settings/profile-details-form';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit } from '@/routes/profile';

export interface IProfilePageProps {
    mustVerifyEmail: boolean;
    status?: string;
    exports: App.Actions.Export.Data.ExportData[] | null;
}

export default function Profile({
    mustVerifyEmail,
    status,
    exports,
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

            {exports !== null && (
                <ExportPanel
                    title="Export my data"
                    description="A zip of your profile, your todos, your comments, chat messages and notes, the tasks assigned to you, and the agents, routines and files that are yours. We email you a link when it is ready."
                    exports={exports}
                    start={storePersonal.form()}
                />
            )}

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
