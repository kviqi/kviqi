import { useState } from 'react';
import { CopyField } from '@/components/copy-field';
import {
    ClaudeSignInChoice,
    DEFAULT_VERTEX_SETTINGS,
    vertexArguments,
} from '@/components/settings/claude-sign-in-choice';
import { installCommand } from '@/components/settings/connect-computer-card';
import {
    InstallTokenButton,
    InstallTokenStatus,
    usePendingInstall,
} from '@/components/settings/install-token-step';
import { SettingsCard } from '@/components/settings/settings-card';

export interface ISharedMachineCardProps {
    serverUrl: string;
    /** How many machines are listed, to notice the new one. */
    runtimeCount: number;
}

/**
 * For stack admins: a one-time token for a machine the whole stack shares,
 * such as a server or a Coder workspace. Every agent put on it is shared.
 */
export function SharedMachineCard({
    serverUrl,
    runtimeCount,
}: ISharedMachineCardProps) {
    const { pending, isConnected, isExpired, start } =
        usePendingInstall(runtimeCount);
    const [vertex, setVertex] = useState(DEFAULT_VERTEX_SETTINGS);

    return (
        <SettingsCard
            title="Add a shared machine"
            description="A server or Coder workspace that is always on and runs agents for everyone in the stack. Agents you put on it are shared with everyone, and they all use the machine's Claude login, so give it the company's Vertex AI project or API key."
        >
            <div className="grid gap-3.5 px-5 pb-5">
                {pending === null || (isExpired && !isConnected) ? (
                    <InstallTokenButton
                        label="Make a shared install token"
                        shared
                        variant="outline"
                        onToken={start}
                    />
                ) : (
                    <>
                        <ClaudeSignInChoice
                            audience="shared"
                            value={vertex}
                            onChange={setVertex}
                        />
                        <CopyField
                            label="On a Linux server"
                            hint="Run this over SSH, as the user that should run the agents."
                            value={installCommand(
                                'linux',
                                serverUrl,
                                pending.token.token,
                                vertexArguments(vertex),
                            )}
                        />
                        <CopyField
                            label="In a Coder workspace"
                            hint="Paste this token into the kviqi template's install token when you create the workspace. Then sign in to Claude Code and GitHub in the workspace’s terminal; the template holds no logins."
                            value={pending.token.token}
                        />
                        <InstallTokenStatus
                            pending={pending}
                            isConnected={isConnected}
                        />
                    </>
                )}
            </div>
        </SettingsCard>
    );
}
