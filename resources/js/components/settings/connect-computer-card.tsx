import { useId, useState } from 'react';
import { RuntimeRiskNotice } from '@/components/agents/runtime-risk-notice';
import { CopyField } from '@/components/copy-field';
import { SegmentedControl } from '@/components/segmented-control';
import {
    ClaudeSignInChoice,
    DEFAULT_VERTEX_SETTINGS,
    vertexArguments,
} from '@/components/settings/claude-sign-in-choice';
import {
    InstallTokenButton,
    InstallTokenStatus,
    usePendingInstall,
} from '@/components/settings/install-token-step';
import { PairWithCodeForm } from '@/components/settings/pair-with-code-form';
import { SettingsCard } from '@/components/settings/settings-card';
import { Button } from '@/components/ui/button';
import { script, windowsScript } from '@/routes/runtime-install';

type TRuntimeDownloadData = App.Actions.AgentRuntime.Data.RuntimeDownloadData;
type TPlatform = 'macos' | 'linux' | 'windows';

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

/**
 * The command that installs kviqi with this token: a shell pipe on macOS and
 * Linux, PowerShell on Windows, where setup options go in an environment variable.
 */
export function installCommand(
    platform: TPlatform,
    serverUrl: string,
    token: string,
    setupArguments: string,
): string {
    if (platform !== 'windows') {
        return `curl -fsSL ${serverUrl}${script.url()} | sh -s -- --token ${token}${setupArguments}`;
    }

    const setupVariable =
        setupArguments === ''
            ? ''
            : `$env:KVIQI_SETUP_ARGS="${setupArguments.trim()}"; `;

    return `$env:KVIQI_TOKEN="${token}"; ${setupVariable}irm ${serverUrl}${windowsScript.url()} | iex`;
}

/** Where to run the install command on this system. */
function installHint(platform: TPlatform): string {
    if (platform === 'windows') {
        return 'Open PowerShell and run this. No admin is needed.';
    }

    return `Open ${platform === 'macos' ? 'Terminal' : 'a terminal'} and run this. It also works on a server over SSH.`;
}

export interface IConnectComputerCardProps {
    downloads: TRuntimeDownloadData[];
    serverUrl: string;
    /** How many machines are paired, to notice the new one. */
    runtimeCount: number;
    /** A pairing code from `kviqi setup`'s link, which opens the code form. */
    code: string;
}

/**
 * One command that installs kviqi, pairs it with an install token and keeps
 * it running. Downloads and the approve-a-code form are below it, for anyone
 * who would rather not pipe a script into a shell.
 */
export function ConnectComputerCard({
    downloads,
    serverUrl,
    runtimeCount,
    code,
}: IConnectComputerCardProps) {
    const [platform, setPlatform] = useState<TPlatform>(guessPlatform);
    const { pending, isConnected, isExpired, start } =
        usePendingInstall(runtimeCount);
    const [isCodeFormOpen, setIsCodeFormOpen] = useState(code !== '');
    const [vertex, setVertex] = useState(DEFAULT_VERTEX_SETTINGS);
    const systemLabelId = useId();
    const platformDownloads = downloads.filter(
        (download) => download.platform === platform,
    );

    const installStep =
        pending === null || (isExpired && !isConnected) ? (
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
                        pending.token.token,
                        vertexArguments(vertex),
                    )}
                />
                <InstallTokenStatus
                    pending={pending}
                    isConnected={isConnected}
                />
            </>
        );

    return (
        <SettingsCard
            title="Connect this computer"
            description={
                <>
                    One command downloads kviqi, pairs it with your account and
                    keeps it running in the background. <RuntimeRiskNotice />
                </>
            }
        >
            <div className="grid gap-3.5 px-5 pb-4">
                <div className="grid gap-2">
                    <span
                        id={systemLabelId}
                        className="text-[13px] font-semibold"
                    >
                        Your system
                    </span>
                    <SegmentedControl<TPlatform>
                        aria-labelledby={systemLabelId}
                        value={platform}
                        options={PLATFORMS}
                        onChange={setPlatform}
                    />
                </div>
                <ClaudeSignInChoice
                    audience="own"
                    value={vertex}
                    onChange={setVertex}
                />
                {installStep}
            </div>
            <div className="grid gap-3 rounded-b-xl border-t border-border bg-muted/40 px-5 py-3 text-[13px] text-muted-foreground">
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
                                            className="font-medium text-primary underline-offset-2 hover:underline"
                                        >
                                            {download.label}
                                        </a>
                                    </span>
                                ))}
                                , then run{' '}
                                <code className="font-mono">
                                    kviqi setup --server {serverUrl}
                                </code>{' '}
                                and approve its code.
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
                {isCodeFormOpen ? <PairWithCodeForm code={code} /> : null}
            </div>
        </SettingsCard>
    );
}
