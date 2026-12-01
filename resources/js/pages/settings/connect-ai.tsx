import { Head } from '@inertiajs/react';
import { ClaudeAppCard } from '@/components/settings/connect-ai/claude-app-card';
import { ClaudeCodeCard } from '@/components/settings/connect-ai/claude-code-card';
import { ConnectedAppList } from '@/components/settings/connect-ai/connected-app-list';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { show } from '@/routes/connect-ai';

export interface IConnectAiPageProps {
    settings: App.Actions.McpConnection.Data.McpConnectionSettingsData;
}

export default function ConnectAi({ settings }: IConnectAiPageProps) {
    return (
        <>
            <Head title="Connect your AI" />

            <SettingsPageHeader
                title="Connect your AI"
                description="Use kviqi from your own Claude or another AI, through MCP. It acts as you, with exactly your permissions."
            />

            <ClaudeAppCard serverUrl={settings.server_url} />

            <ClaudeCodeCard
                serverUrl={settings.server_url}
                apiTokens={settings.api_tokens}
            />

            <SettingsCard title="Connected apps">
                <div className="px-5 pb-5">
                    <ConnectedAppList connectedApps={settings.connected_apps} />
                </div>
            </SettingsCard>
        </>
    );
}

ConnectAi.layout = {
    breadcrumbs: [
        {
            title: 'Connect your AI',
            href: show(),
        },
    ],
};
