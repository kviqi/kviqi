import { router } from '@inertiajs/react';
import { Cpu } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { destroy } from '@/routes/runtimes';

type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;

export interface IRuntimeListProps {
    runtimes: TAgentRuntimeData[];
}

/** The paired machines, each with a way to revoke it. */
export function RuntimeList({ runtimes }: IRuntimeListProps) {
    const [revoking, setRevoking] = useState<TAgentRuntimeData | null>(null);
    const [isProcessing, setIsProcessing] = useState(false);

    const revoke = (): void => {
        if (revoking === null) {
            return;
        }

        router.delete(destroy.url(revoking.public_id), {
            preserveScroll: true,
            onStart: () => setIsProcessing(true),
            onSuccess: () => {
                setRevoking(null);
                toast.success('Machine revoked');
            },
            onError: () => toast.error('The machine was not revoked'),
            onFinish: () => setIsProcessing(false),
        });
    };

    if (runtimes.length === 0) {
        return (
            <div className="rounded-lg border border-dashed p-6 text-center">
                <Cpu
                    className="mx-auto size-5 text-muted-foreground"
                    aria-hidden
                />
                <p className="mt-2 text-sm font-medium">No machines yet</p>
                <p className="mt-1 text-[13px] text-muted-foreground">
                    Run the kviqi runtime on a machine, then approve its pairing
                    code above.
                </p>
            </div>
        );
    }

    return (
        <>
            <ul className="divide-y divide-border rounded-lg border">
                {runtimes.map((runtime) => (
                    <li
                        key={runtime.public_id}
                        className="flex min-h-11 items-center justify-between gap-4 px-3 py-2.5"
                    >
                        <div className="min-w-0 space-y-0.5">
                            <div className="flex items-center gap-2">
                                <span className="truncate text-sm font-medium">
                                    {runtime.name}
                                </span>
                                {runtime.is_shared ? (
                                    <Badge variant="outline">Shared</Badge>
                                ) : null}
                                {runtime.revoked_at !== null ? (
                                    <Badge variant="secondary">Revoked</Badge>
                                ) : null}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {runtime.is_shared
                                    ? `Added by ${runtime.owner_name ?? 'someone'}`
                                    : runtime.owner_name}
                                {runtime.kind === 'machine' &&
                                    runtime.last_seen_at !== null &&
                                    ` · Last seen ${formatRelativeTime(runtime.last_seen_at)}`}
                            </p>
                        </div>
                        {runtime.revoked_at === null && runtime.can_revoke ? (
                            <Button
                                variant="outline"
                                className="min-h-11 sm:min-h-9"
                                onClick={() => setRevoking(runtime)}
                            >
                                Revoke
                            </Button>
                        ) : null}
                    </li>
                ))}
            </ul>

            <ConfirmDestructiveDialog
                open={revoking !== null}
                title={`Revoke ${revoking?.name ?? 'this machine'}?`}
                description={`It stops running ${revoking?.is_shared ? 'shared agents for everyone' : 'agents for you'} straight away, and has to be paired again to come back. This cannot be undone.`}
                confirmLabel="Revoke machine"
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
