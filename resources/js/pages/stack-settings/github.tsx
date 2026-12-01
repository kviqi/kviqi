import { Head } from '@inertiajs/react';
import { GitHubSetupNotice } from '@/components/settings/github-setup-notice';
import { GitHubTokenForm } from '@/components/settings/github-token-form';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { edit as editGitHubSettings } from '@/routes/github-settings';

export interface IGitHubSettingsPageProps {
    settings: App.Actions.GitHub.Data.GitHubSettingsData;
}

export default function GitHubSettings({ settings }: IGitHubSettingsPageProps) {
    return (
        <>
            <Head title="GitHub" />

            <SettingsPageHeader
                title="GitHub"
                description="A read-only token that shows pull request status on tasks"
            />

            <GitHubTokenForm settings={settings} />
            <GitHubSetupNotice />
        </>
    );
}

GitHubSettings.layout = {
    breadcrumbs: [
        {
            title: 'Stack settings',
            href: editAiSettings(),
        },
        {
            title: 'GitHub',
            href: editGitHubSettings(),
        },
    ],
};
