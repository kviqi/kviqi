import { useState } from 'react';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';

export interface IDeleteMessageDialogProps {
    onClose(): void;
}

/**
 * Asks before deleting your own message, and deletes it with its reactions.
 */
export function DeleteMessageDialog({ onClose }: IDeleteMessageDialogProps) {
    const { remove } = useMessageActionsContext();
    const [isDeleting, setIsDeleting] = useState(false);

    const confirm = (): void => {
        setIsDeleting(true);
        remove({
            onSuccess: onClose,
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <ConfirmDestructiveDialog
            open
            title="Delete this message?"
            description="It is removed for everyone in the conversation, with its reactions. This cannot be undone."
            confirmLabel="Delete message"
            isProcessing={isDeleting}
            onOpenChange={(open) => !open && onClose()}
            onConfirm={confirm}
        />
    );
}
