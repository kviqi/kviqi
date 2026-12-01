import { CircleStop } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { cn } from '@/lib/utils';

export interface IStopAgentRunButtonProps {
    agentName: string;
    runPublicId: string;
    onStop(runPublicId: string): Promise<void>;
    className?: string;
}

/** Stop, after asking, for a run that is waiting or working. */
export function StopAgentRunButton({
    agentName,
    runPublicId,
    onStop,
    className,
}: IStopAgentRunButtonProps) {
    const [isConfirming, setIsConfirming] = useState(false);
    const [isStopping, setIsStopping] = useState(false);

    const handleStop = async (): Promise<void> => {
        setIsStopping(true);
        await onStop(runPublicId);
        setIsStopping(false);
        setIsConfirming(false);
    };

    return (
        <>
            <button
                type="button"
                onClick={() => setIsConfirming(true)}
                disabled={isStopping}
                className={cn(
                    'inline-flex h-7 shrink-0 items-center rounded-[7px] border border-messages-working/40 bg-background px-3 text-[13px] font-semibold text-foreground transition-colors hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:opacity-60 pointer-coarse:h-11',
                    className,
                )}
            >
                Stop
            </button>
            <ConfirmDestructiveDialog
                open={isConfirming}
                title={`Stop ${agentName}?`}
                description="The agent stops where it is, and this run can't be restarted. You can ask it again."
                confirmLabel="Stop run"
                icon={CircleStop}
                isProcessing={isStopping}
                onOpenChange={setIsConfirming}
                onConfirm={() => void handleStop()}
            />
        </>
    );
}
