import { Head } from '@inertiajs/react';
import { NotificationSettingsForm } from '@/components/settings/notification-settings-form';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editNotificationSettings } from '@/routes/notifications-settings';

export interface INotificationSettingsPageProps {
    settings: App.Actions.NotificationSettings.Data.NotificationSettingsData;
}

export default function NotificationSettings({
    settings,
}: INotificationSettingsPageProps) {
    return (
        <>
            <Head title="Notifications" />

            <SettingsPageHeader
                title="Notifications"
                description="Choose which assignments, mentions, replies and agent updates are emailed to you"
            />

            <NotificationSettingsForm
                key={`${settings.email_assigned}-${settings.email_mentioned}-${settings.email_replied}-${settings.email_agent_waiting}-${settings.email_mode}-${settings.digest_hour}-${settings.digest_timezone}`}
                settings={settings}
            />
        </>
    );
}

NotificationSettings.layout = {
    breadcrumbs: [
        {
            title: 'Notification settings',
            href: editNotificationSettings(),
        },
    ],
};
