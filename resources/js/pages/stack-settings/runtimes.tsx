import { Head } from '@inertiajs/react';
import { ApiMachineCard } from '@/components/settings/api-machine-card';
import { ConnectComputerCard } from '@/components/settings/connect-computer-card';
import { CursorCloudCard } from '@/components/settings/cursor-cloud-card';
import { RuntimeList } from '@/components/settings/runtime-list';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { SharedMachineCard } from '@/components/settings/shared-machine-card';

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
                description="Machines that run agents. Your own machine runs only your agents. A shared machine runs agents for everyone in the stack."
            />

            <ConnectComputerCard
                downloads={downloads}
                serverUrl={serverUrl}
                runtimeCount={
                    runtimes.filter((runtime) => !runtime.is_shared).length
                }
                code={code}
            />

            {canShare ? (
                <SharedMachineCard
                    serverUrl={serverUrl}
                    runtimeCount={
                        runtimes.filter((runtime) => runtime.is_shared).length
                    }
                />
            ) : null}

            <CursorCloudCard canShare={canShare} />

            <ApiMachineCard canShare={canShare} />

            <SettingsCard title="Machines">
                <div className="px-5 pb-5">
                    <RuntimeList runtimes={runtimes} />
                </div>
            </SettingsCard>
        </>
    );
}
