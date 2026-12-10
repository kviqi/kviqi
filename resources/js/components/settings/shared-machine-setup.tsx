import { useState } from 'react';
import { CopyField } from '@/components/copy-field';
import {
    installCommand,
    InstallTokenButton,
    InstallTokenStatus,
    usePendingInstall,
} from '@/components/settings/install-token-step';
import {
    DEFAULT_VERTEX_SETTINGS,
    VertexAiChoice,
    vertexArguments,
} from '@/components/settings/vertex-ai-choice';

export interface ISharedMachineSetupProps {
    serverUrl: string;
    /** How many runtimes are listed, to notice the new one. */
    runtimeCount: number;
}

/**
 * For stack admins: a one-time token for a machine the whole stack shares,
 * such as a server or a Coder workspace. Every agent put on it is shared.
 */
export function SharedMachineSetup({
    serverUrl,
    runtimeCount,
}: ISharedMachineSetupProps) {
    const { shown, isConnected, isExpired, start } =
        usePendingInstall(runtimeCount);
    const [vertex, setVertex] = useState(DEFAULT_VERTEX_SETTINGS);

    return (
        <div className="grid gap-4">
            <VertexAiChoice
                audience="shared"
                value={vertex}
                onChange={setVertex}
            />
            {shown === null ? (
                <InstallTokenButton
                    label={
                        isExpired
                            ? 'Make a new shared install token'
                            : 'Make a shared install token'
                    }
                    shared
                    onToken={start}
                />
            ) : (
                <>
                    <CopyField
                        label="On a Linux server"
                        hint="Run this over SSH, as the user that should run the agents."
                        value={installCommand(
                            'linux',
                            serverUrl,
                            shown.token.token,
                            vertexArguments(vertex),
                        )}
                    />
                    <CopyField
                        label="In a Coder workspace"
                        hint="Paste this token into the kviqi template's install token when you create the workspace. Then sign in to your AI tools and GitHub in the workspace’s terminal; the template holds no logins."
                        value={shown.token.token}
                    />
                    <InstallTokenStatus
                        pending={shown}
                        isConnected={isConnected}
                    />
                </>
            )}
        </div>
    );
}
