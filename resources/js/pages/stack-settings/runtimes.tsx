import { Head } from '@inertiajs/react';
import { AddRuntimeCard } from '@/components/settings/add-runtime-card';
import { ApprovePairingCard } from '@/components/settings/approve-pairing-card';
import { RuntimeList } from '@/components/settings/runtime-list';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';

type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;
type TRuntimeDownloadData = App.Actions.AgentRuntime.Data.RuntimeDownloadData;

export interface IRuntimesPageProps {
    runtimes: TAgentRuntimeData[];
    code: string;
    downloads: TRuntimeDownloadData[];
    server_url: string;
    /** Whether you may add a machine the whole stack shares. */
    can_share: boolean;
}

export default function Runtimes({
    runtimes,
    code,
    downloads,
    server_url: serverUrl,
    can_share: canShare,
}: IRuntimesPageProps) {
    return (
        <>
            <Head title="Runtimes" />

            <SettingsPageHeader
                title="Runtimes"
                description="A runtime is where your agents do their work: your own computer, a shared server, Cursor Cloud, or kviqi's server with an API key."
            />

            {code !== '' ? <ApprovePairingCard code={code} /> : null}

            <SettingsCard title="Your runtimes">
                <div className="px-5 pb-5">
                    <RuntimeList runtimes={runtimes} />
                </div>
            </SettingsCard>

            <AddRuntimeCard
                runtimes={runtimes}
                downloads={downloads}
                serverUrl={serverUrl}
                canShare={canShare}
            />
        </>
    );
}
