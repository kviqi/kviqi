import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { destroy as destroyConnection } from '@/routes/connections';

type TConnectionData = App.Actions.AgentConnection.Data.ConnectionData;

export interface IDeleteConnectionDialogProps {
    connection: TConnectionData | null;
    onOpenChange(open: boolean): void;
}

/** Asks before removing a connection, which every agent it is granted to loses. */
export function DeleteConnectionDialog({
    connection,
    onOpenChange,
}: IDeleteConnectionDialogProps) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!connection) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyConnection.url(connection.public_id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Connection removed');
                onOpenChange(false);
            },
            onError: () => toast.error('Could not remove the connection'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <ConfirmDestructiveDialog
            open={connection !== null}
            onOpenChange={onOpenChange}
            title={`Remove ${connection?.name ?? 'this connection'}?`}
            description="Its token, tools and grants go with it, and agents lose its tools at once. This cannot be undone."
            confirmLabel="Remove connection"
            isProcessing={isDeleting}
            onConfirm={handleDelete}
        />
    );
}
