import { router } from '@inertiajs/react';
import { Plug } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { Button } from '@/components/ui/button';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { revoke as revokeConnectedApp } from '@/routes/connect-ai/apps';

type TConnectedAppData = App.Actions.McpConnection.Data.ConnectedAppData;

export interface IConnectedAppListProps {
    connectedApps: TConnectedAppData[];
}

/** The AI apps signed in to kviqi as you, each with a way to disconnect it. */
export function ConnectedAppList({ connectedApps }: IConnectedAppListProps) {
    const [revoking, setRevoking] = useState<TConnectedAppData | null>(null);
    const [isProcessing, setIsProcessing] = useState(false);

    const revoke = (): void => {
        if (revoking === null) {
            return;
        }

        router.delete(revokeConnectedApp.url(revoking.id), {
            only: ['settings'],
            preserveScroll: true,
            onStart: () => setIsProcessing(true),
            onSuccess: () => {
                setRevoking(null);
                toast.success('App disconnected');
            },
            onError: () => toast.error('The app was not disconnected'),
            onFinish: () => setIsProcessing(false),
        });
    };

    if (connectedApps.length === 0) {
        return (
            <div className="rounded-lg border border-dashed p-6 text-center">
                <Plug
                    className="mx-auto size-5 text-muted-foreground"
                    aria-hidden
                />
                <p className="mt-2 text-sm font-medium">No apps connected</p>
                <p className="mt-1 text-[13px] text-muted-foreground">
                    Apps you approve appear here.
                </p>
            </div>
        );
    }

    return (
        <>
            <ul className="divide-y divide-border rounded-lg border">
                {connectedApps.map((app) => (
                    <li
                        key={app.id}
                        className="flex min-h-11 items-center justify-between gap-4 px-3 py-2.5"
                    >
                        <div className="min-w-0 space-y-0.5">
                            <p className="truncate text-sm font-medium">
                                {app.name}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                Connected {formatRelativeTime(app.connected_at)}{' '}
                                · Active{' '}
                                {formatRelativeTime(app.last_active_at)}
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            className="min-h-11 sm:min-h-9"
                            onClick={() => setRevoking(app)}
                        >
                            Disconnect
                        </Button>
                    </li>
                ))}
            </ul>

            <ConfirmDestructiveDialog
                open={revoking !== null}
                title={`Disconnect ${revoking?.name ?? 'this app'}?`}
                description="It can no longer use kviqi as you. To use it again, connect it and approve it again."
                confirmLabel="Disconnect"
                isProcessing={isProcessing}
                onOpenChange={(open) => {
                    if (!open) {
                        setRevoking(null);
                    }
                }}
                onConfirm={revoke}
            />
        </>
    );
}
