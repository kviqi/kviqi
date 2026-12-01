import { Head } from '@inertiajs/react';
import { AiSettingsForm } from '@/components/settings/ai-settings-form';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editAiSettings } from '@/routes/ai-settings';

type TAiSettingsPage = App.Actions.AiSettings.Data.AiSettingsPageData;

export interface IAiSettingsPageProps {
    settings: TAiSettingsPage['settings'];
    providers: TAiSettingsPage['providers'];
}

export default function AiSettings({
    settings,
    providers,
}: IAiSettingsPageProps) {
    return (
        <>
            <Head title="AI" />

            <SettingsPageHeader
                title="AI"
                description="The workspace's AI provider, model and key, for features like standup summaries"
            />

            <AiSettingsForm page={{ settings, providers }} />
        </>
    );
}

AiSettings.layout = {
    breadcrumbs: [
        {
            title: 'Stack settings',
            href: editAiSettings(),
        },
        {
            title: 'AI',
            href: editAiSettings(),
        },
    ],
};
