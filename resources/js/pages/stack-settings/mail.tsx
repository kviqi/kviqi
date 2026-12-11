import { Head } from '@inertiajs/react';
import { MailSettingsForm } from '@/components/settings/mail-settings-form';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { edit as editMailSettings } from '@/routes/mail-settings';

export interface IMailSettingsPageProps {
    settings: App.Actions.MailSettings.Data.StackMailSettingsData;
}

export default function MailSettings({ settings }: IMailSettingsPageProps) {
    return (
        <>
            <Head title="Mail" />

            <SettingsPageHeader
                title="Mail"
                description="Send routine emails through your workspace's own SMTP server or Resend account, with no shared sending limit"
            />

            <MailSettingsForm
                key={`${settings.configured}-${settings.provider ?? ''}-${settings.from_address ?? ''}-${settings.host ?? ''}-${settings.verified_at ?? ''}`}
                settings={settings}
            />
        </>
    );
}

MailSettings.layout = {
    breadcrumbs: [
        {
            title: 'Stack settings',
            href: editAiSettings(),
        },
        {
            title: 'Mail',
            href: editMailSettings(),
        },
    ],
};
