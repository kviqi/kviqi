import { useId, useState } from 'react';
import { RuntimeRiskNotice } from '@/components/agents/runtime-risk-notice';
import { CopyField } from '@/components/copy-field';
import { SegmentedControl } from '@/components/segmented-control';
import type { TPlatform } from '@/components/settings/install-token-step';
import {
    installCommand,
    InstallTokenButton,
    InstallTokenStatus,
    usePendingInstall,
} from '@/components/settings/install-token-step';
import { PairWithCodeForm } from '@/components/settings/pair-with-code-form';
import {
    DEFAULT_VERTEX_SETTINGS,
    VertexAiChoice,
    vertexArguments,
} from '@/components/settings/vertex-ai-choice';
import { Button } from '@/components/ui/button';
import { DESKTOP_APP_DOWNLOAD_URL } from '@/lib/desktop-app';

type TRuntimeDownloadData = App.Actions.AgentRuntime.Data.RuntimeDownloadData;

const LINK_CLASS =
    'font-medium text-primary underline-offset-2 hover:underline';

const PLATFORMS: { value: TPlatform; label: string }[] = [
    { value: 'macos', label: 'macOS' },
    { value: 'linux', label: 'Linux' },
    { value: 'windows', label: 'Windows' },
];

/** The system this browser runs on, as a first guess. */
function guessPlatform(): TPlatform {
    const userAgent =
        typeof navigator === 'undefined' ? '' : navigator.userAgent;

    if (/Mac/.test(userAgent)) {
        return 'macos';
    }

    return /Win/.test(userAgent) ? 'windows' : 'linux';
}

/** Where to run the install command on this system. */
function installHint(platform: TPlatform): string {
    if (platform === 'windows') {
        return 'Open PowerShell and run this. No admin is needed.';
    }

    return `Open ${platform === 'macos' ? 'Terminal' : 'a terminal'} and run this. It also works on a server over SSH.`;
}

export interface IConnectComputerSetupProps {
    downloads: TRuntimeDownloadData[];
    serverUrl: string;
    /** How many runtimes are listed, to notice the new one. */
    runtimeCount: number;
}

/**
 * One command that installs kviqi, pairs it with an install token and keeps
 * it running. The desktop app, downloads and the approve-a-code form are
 * below it, for anyone who would rather not pipe a script into a shell. A
 * code from a link gets its own card instead (`ApprovePairingCard`).
 */
export function ConnectComputerSetup({
    downloads,
    serverUrl,
    runtimeCount,
}: IConnectComputerSetupProps) {
    const [platform, setPlatform] = useState<TPlatform>(guessPlatform);
    const { shown, isConnected, isExpired, start } =
        usePendingInstall(runtimeCount);
    const [isCodeFormOpen, setIsCodeFormOpen] = useState(false);
    const [vertex, setVertex] = useState(DEFAULT_VERTEX_SETTINGS);
    const systemLabelId = useId();
    const platformDownloads = downloads.filter(
        (download) => download.platform === platform,
    );

    return (
        <div className="grid gap-4">
            <div className="grid gap-2">
                <span id={systemLabelId} className="text-[13px] font-semibold">
                    1. Your system
                </span>
                <SegmentedControl<TPlatform>
                    aria-labelledby={systemLabelId}
                    value={platform}
                    options={PLATFORMS}
                    onChange={setPlatform}
                />
            </div>
            <div className="grid gap-2">
                <span className="text-[13px] font-semibold">
                    2. Where models come from
                </span>
                <VertexAiChoice
                    audience="own"
                    value={vertex}
                    onChange={setVertex}
                />
            </div>
            <div className="grid gap-2">
                <span className="text-[13px] font-semibold">
                    3. Install and connect
                </span>
                {shown === null ? (
                    <InstallTokenButton
                        label={
                            isExpired
                                ? 'Make a new install command'
                                : 'Make the install command'
                        }
                        onToken={start}
                    />
                ) : (
                    <>
                        <CopyField
                            label="Install command"
                            hint={installHint(platform)}
                            value={installCommand(
                                platform,
                                serverUrl,
                                shown.token.token,
                                vertexArguments(vertex),
                            )}
                        />
                        <InstallTokenStatus
                            pending={shown}
                            isConnected={isConnected}
                        />
                    </>
                )}
            </div>
            <RuntimeRiskNotice />
            <div className="grid gap-3 border-t border-border pt-3 text-[13px] text-muted-foreground">
                {platform === 'linux' ? (
                    <p>
                        Or use the{' '}
                        <a
                            href={DESKTOP_APP_DOWNLOAD_URL}
                            className={LINK_CLASS}
                        >
                            kviqi desktop app
                        </a>
                        . It runs your agents while it's open, with nothing else
                        to install. In the app, press Ctrl+Shift+A and turn
                        agents on. It shows a code: approve it with{' '}
                        <strong className="font-medium text-foreground">
                            I have a code
                        </strong>{' '}
                        below, and give the computer a name you'll recognise.
                    </p>
                ) : null}
                <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <p className="min-w-0 flex-1">
                        {platformDownloads.length > 0 ? (
                            <>
                                Rather download it yourself?{' '}
                                {platformDownloads.map((download, index) => (
                                    <span key={download.url}>
                                        {index > 0 ? ' · ' : null}
                                        <a
                                            href={download.url}
                                            className={LINK_CLASS}
                                        >
                                            {download.label}
                                        </a>
                                    </span>
                                ))}
                                , then run{' '}
                                <code className="font-mono">
                                    kviqi setup --server {serverUrl}
                                </code>{' '}
                                and approve the code it shows.
                            </>
                        ) : (
                            'Paired with kviqi setup instead? Approve the code it shows.'
                        )}
                    </p>
                    {isCodeFormOpen ? null : (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setIsCodeFormOpen(true)}
                            className="min-h-11 sm:min-h-8"
                        >
                            I have a code
                        </Button>
                    )}
                </div>
                {isCodeFormOpen ? <PairWithCodeForm code="" /> : null}
            </div>
        </div>
    );
}
