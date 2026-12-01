import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import type { TAgentData } from '@/lib/agent-kinds';
import { destroy as destroyAgent } from '@/routes/agents';

export interface IDeleteAgentDialogProps {
    agent: TAgentData | null;
    open: boolean;
    onOpenChange(open: boolean): void;
}

/** Asks before deleting an agent, and says what stays. */
export function DeleteAgentDialog({
    agent,
    open,
    onOpenChange,
}: IDeleteAgentDialogProps) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!agent) {
            return;
        }

        setIsDeleting(true);

        router.delete(destroyAgent.url(agent.public_id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Agent deleted');
                onOpenChange(false);
            },
            onError: () => toast.error('Could not delete agent'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <ConfirmDestructiveDialog
            open={open}
            onOpenChange={onOpenChange}
            title={`Delete ${agent?.name ?? 'this agent'}?`}
            description="It stops working and loses its container access. Its comments and history stay. This cannot be undone."
            confirmLabel="Delete agent"
            isProcessing={isDeleting}
            onConfirm={handleDelete}
        />
    );
}
