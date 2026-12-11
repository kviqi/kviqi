import { router } from '@inertiajs/react';
import { Cpu } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { RuntimeRenameDialog } from '@/components/settings/runtime-rename-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { PRETEND_AGENT_TOOL, runtimeToolLabel } from '@/lib/agent-tools';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { destroy } from '@/routes/runtimes';

type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;

/** What a runtime runs agents with: "Claude Code, Gemini CLI". The pretend agent is left out. */
function toolsSummary(runtime: TAgentRuntimeData): string {
    const labels = runtime.tools
        .filter((tool) => tool.id !== PRETEND_AGENT_TOOL)
        .map(runtimeToolLabel);

    return labels.length > 0 ? labels.join(', ') : 'No AI tools found';
}

export interface IRuntimeListProps {
    runtimes: TAgentRuntimeData[];
}

/** Your runtimes and the stack's shared ones, each with the tools it found and a way to rename or revoke it. */
export function RuntimeList({ runtimes }: IRuntimeListProps) {
    const [revoking, setRevoking] = useState<TAgentRuntimeData | null>(null);
    const [renaming, setRenaming] = useState<TAgentRuntimeData | null>(null);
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
                toast.success('Runtime revoked');
            },
            onError: () => toast.error('The runtime was not revoked'),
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
                <p className="mt-2 text-sm font-medium">No runtimes yet</p>
                <p className="mt-1 text-[13px] text-muted-foreground">
                    Add one below, so agents have somewhere to run.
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
                            <p className="text-xs text-muted-foreground">
                                {toolsSummary(runtime)}
                            </p>
                        </div>
                        {runtime.revoked_at === null && runtime.can_revoke ? (
                            <div className="flex shrink-0 gap-2">
                                <Button
                                    variant="outline"
                                    className="min-h-11 sm:min-h-9"
                                    onClick={() => setRenaming(runtime)}
                                >
                                    Rename
                                </Button>
                                <Button
                                    variant="outline"
                                    className="min-h-11 sm:min-h-9"
                                    onClick={() => setRevoking(runtime)}
                                >
                                    Revoke
                                </Button>
                            </div>
                        ) : null}
                    </li>
                ))}
            </ul>

            <RuntimeRenameDialog
                runtime={renaming}
                onClose={() => setRenaming(null)}
            />

            <ConfirmDestructiveDialog
                open={revoking !== null}
                title={`Revoke ${revoking?.name ?? 'this runtime'}?`}
                description={`It stops running ${revoking?.is_shared ? 'shared agents for everyone' : 'agents for you'} straight away, and has to be paired again to come back. This cannot be undone.`}
                confirmLabel="Revoke runtime"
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
