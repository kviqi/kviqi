import { Deferred, Head } from '@inertiajs/react';
import {
    GitHubAppCard,
    GitHubAppCardSkeleton,
} from '@/components/settings/github-app-card';
import { GitHubSetupNotice } from '@/components/settings/github-setup-notice';
import { GitHubTokenForm } from '@/components/settings/github-token-form';
import { GreptileKeyForm } from '@/components/settings/greptile-key-form';
import { GreptileMinimumScoreCard } from '@/components/settings/greptile-minimum-score-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { edit as editGitHubSettings } from '@/routes/github-settings';

export interface IGitHubSettingsPageProps {
    settings: App.Actions.GitHub.Data.GitHubSettingsData;
    greptile: App.Actions.Greptile.Data.GreptileSettingsData;
    /** Deferred: GitHub is asked where the app is installed. */
    app?: App.Actions.GitHub.Data.GitHubAppData | null;
}

export default function GitHubSettings({
    settings,
    greptile,
    app,
}: IGitHubSettingsPageProps) {
    return (
        <>
            <Head title="GitHub" />

            <SettingsPageHeader
                title="GitHub"
                description="How shared agents and kviqi itself work with GitHub"
            />

            <Deferred data="app" fallback={<GitHubAppCardSkeleton />}>
                <GitHubAppCard app={app ?? null} />
            </Deferred>
            <GitHubTokenForm settings={settings} />
            <GreptileKeyForm settings={greptile} />
            {greptile.has_api_key ? (
                <GreptileMinimumScoreCard
                    minimumScore={greptile.minimum_score}
                />
            ) : null}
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
