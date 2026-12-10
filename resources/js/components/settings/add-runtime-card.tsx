import * as ToggleGroupPrimitive from '@radix-ui/react-toggle-group';
import type { LucideIcon } from 'lucide-react';
import { Cloud, KeyRound, Laptop, Server } from 'lucide-react';
import type { ReactNode } from 'react';
import { useId, useState } from 'react';
import { ApiMachineSetup } from '@/components/settings/api-machine-setup';
import { ConnectComputerSetup } from '@/components/settings/connect-computer-setup';
import { CursorCloudSetup } from '@/components/settings/cursor-cloud-setup';
import { SettingsCard } from '@/components/settings/settings-card';
import { SharedMachineSetup } from '@/components/settings/shared-machine-setup';
import { TOOL_LIST } from '@/components/welcome/constants';

type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;
type TRuntimeDownloadData = App.Actions.AgentRuntime.Data.RuntimeDownloadData;
type TRuntimeOption = 'computer' | 'shared' | 'cursor' | 'api';

interface IRuntimeOption {
    value: TRuntimeOption;
    title: string;
    summary: string;
    icon: LucideIcon;
}

const OPTIONS: IRuntimeOption[] = [
    {
        value: 'computer',
        title: 'This computer',
        summary: `Your agents, with the tools you have: ${TOOL_LIST}.`,
        icon: Laptop,
    },
    {
        value: 'shared',
        title: 'A shared server',
        summary:
            'An always-on server or Coder workspace that runs shared agents for the whole stack.',
        icon: Server,
    },
    {
        value: 'cursor',
        title: 'Cursor Cloud',
        summary:
            'Coding agents on Cursor’s cloud, billed to your Cursor plan. No machine needed.',
        icon: Cloud,
    },
    {
        value: 'api',
        title: 'An API key',
        summary:
            'General agents on kviqi’s server with an OpenAI, OpenRouter or Anthropic key. No files or commands.',
        icon: KeyRound,
    },
];

export interface IAddRuntimeCardProps {
    runtimes: TAgentRuntimeData[];
    downloads: TRuntimeDownloadData[];
    serverUrl: string;
    /** Whether you may add a runtime the whole stack shares. */
    canShare: boolean;
}

/**
 * Every way to add a runtime in one card: pick where agents should run, and
 * only that option's setup is shown.
 */
export function AddRuntimeCard({
    runtimes,
    downloads,
    serverUrl,
    canShare,
}: IAddRuntimeCardProps) {
    const [choice, setChoice] = useState<TRuntimeOption>('computer');
    const labelId = useId();
    const options = canShare
        ? OPTIONS
        : OPTIONS.filter((option) => option.value !== 'shared');
    const ownCount = runtimes.filter((runtime) => !runtime.is_shared).length;
    const sharedCount = runtimes.length - ownCount;

    const renderSetup = (): ReactNode => {
        switch (choice) {
            case 'computer':
                return (
                    <ConnectComputerSetup
                        downloads={downloads}
                        serverUrl={serverUrl}
                        runtimeCount={ownCount}
                    />
                );
            case 'shared':
                return (
                    <SharedMachineSetup
                        serverUrl={serverUrl}
                        runtimeCount={sharedCount}
                    />
                );
            case 'cursor':
                return <CursorCloudSetup canShare={canShare} />;
            case 'api':
                return <ApiMachineSetup canShare={canShare} />;
        }
    };

    return (
        <SettingsCard
            title="Add a runtime"
            description={<span id={labelId}>Where should agents run?</span>}
        >
            <div className="grid gap-5 px-5 pb-5">
                <ToggleGroupPrimitive.Root
                    type="single"
                    value={choice}
                    onValueChange={(next) => {
                        if (next !== '') {
                            setChoice(next as TRuntimeOption);
                        }
                    }}
                    aria-labelledby={labelId}
                    className="grid gap-2 sm:grid-cols-2"
                >
                    {options.map(({ value, title, summary, icon: Icon }) => (
                        <ToggleGroupPrimitive.Item
                            key={value}
                            value={value}
                            className="flex min-h-11 items-start gap-3 rounded-lg border bg-background p-3 text-left transition-colors outline-none hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/50 data-[state=on]:border-primary data-[state=on]:bg-primary/5"
                        >
                            <Icon
                                aria-hidden
                                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            />
                            <span className="grid gap-0.5">
                                <span className="text-sm font-semibold">
                                    {title}
                                </span>
                                <span className="text-[12.5px] text-muted-foreground">
                                    {summary}
                                </span>
                            </span>
                        </ToggleGroupPrimitive.Item>
                    ))}
                </ToggleGroupPrimitive.Root>
                {renderSetup()}
            </div>
        </SettingsCard>
    );
}
