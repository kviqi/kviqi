import type { Page } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { useEffect, useState } from 'react';
import { RelativeTime } from '@/components/relative-time';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { usePollWhile } from '@/hooks/use-poll-while';
import { reloadRuntimes } from '@/lib/reload-runtimes';
import { installToken as installTokenRoute } from '@/routes/runtimes';

type TInstallTokenData = App.Actions.AgentRuntime.Data.InstallTokenData;

/** An install token, and how many machines there were when it was made. */
export interface IPendingInstall {
    token: TInstallTokenData;
    runtimeCount: number;
}

export interface IUsePendingInstallReturn {
    pending: IPendingInstall | null;
    isConnected: boolean;
    isExpired: boolean;
    /** Waits for a machine to pair with this new token. */
    start(token: TInstallTokenData): void;
}

/**
 * Waits for a machine to pair with an install token: it reloads the machines
 * until one more appears, and stops when the token expires.
 */
export function usePendingInstall(
    runtimeCount: number,
): IUsePendingInstallReturn {
    const [pending, setPending] = useState<IPendingInstall | null>(null);
    const [isExpired, setIsExpired] = useState(false);
    const isConnected = pending !== null && runtimeCount > pending.runtimeCount;

    // The token stops working when it expires, so stop waiting then too.
    useEffect(() => {
        if (pending === null) {
            return;
        }

        const timeoutId = window.setTimeout(
            () => setIsExpired(true),
            Date.parse(pending.token.expires_at) - Date.now(),
        );

        return () => window.clearTimeout(timeoutId);
    }, [pending]);

    usePollWhile(
        reloadRuntimes,
        pending !== null && !isConnected && !isExpired,
    );

    return {
        pending,
        isConnected,
        isExpired,
        start: (token) => {
            setIsExpired(false);
            setPending({ token, runtimeCount });
        },
    };
}

export interface IInstallTokenButtonProps {
    label: string;
    /** A token for a machine the whole stack shares. Stack admins only. */
    shared?: boolean;
    variant?: 'default' | 'outline';
    onToken(token: TInstallTokenData): void;
}

/** Makes a one-time install token, which the server flashes back once. */
export function InstallTokenButton({
    label,
    shared = false,
    variant = 'default',
    onToken,
}: IInstallTokenButtonProps) {
    return (
        <Form
            {...installTokenRoute.form()}
            options={{ only: ['runtimes'], preserveScroll: true }}
            onSuccess={(page: Page) =>
                onToken(
                    (page.flash as { install_token: TInstallTokenData })
                        .install_token,
                )
            }
            disableWhileProcessing
        >
            {({ processing }) => (
                <>
                    {shared ? (
                        <input type="hidden" name="shared" value="1" />
                    ) : null}
                    <Button
                        type="submit"
                        variant={variant}
                        disabled={processing}
                        className="min-h-11 sm:min-h-9"
                    >
                        {processing ? <Spinner /> : null}
                        {label}
                    </Button>
                </>
            )}
        </Form>
    );
}

export interface IInstallTokenStatusProps {
    pending: IPendingInstall;
    isConnected: boolean;
}

/** "Connected", or that it is waiting for the machine until the token expires. */
export function InstallTokenStatus({
    pending,
    isConnected,
}: IInstallTokenStatusProps) {
    return (
        <p
            role="status"
            className="flex items-center gap-2 text-[13px] text-muted-foreground"
        >
            {isConnected ? (
                <>
                    <CircleCheck
                        aria-hidden
                        className="size-4 text-messages-done"
                    />
                    Connected. It is listed under Machines.
                </>
            ) : (
                <>
                    <span
                        aria-hidden
                        className="size-2 animate-pulse rounded-full bg-warning"
                    />
                    Waiting for the machine… The token works once, until{' '}
                    <RelativeTime
                        value={pending.token.expires_at}
                        format="clock"
                    />
                    .
                </>
            )}
        </p>
    );
}
