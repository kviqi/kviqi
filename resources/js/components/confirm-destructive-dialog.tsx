import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useRef } from 'react';
import { DestructiveDialogHeader } from '@/components/destructive-dialog-header';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogFooter } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

export interface IConfirmDestructiveDialogProps {
    open: boolean;
    /** Names the thing, such as "Delete this message?". */
    title: string;
    /** What happens to it, ending with "This cannot be undone." when it cannot. */
    description: ReactNode;
    /** Repeats the verb, such as "Delete message". */
    confirmLabel: string;
    isProcessing: boolean;
    icon?: LucideIcon;
    onOpenChange(open: boolean): void;
    onConfirm(): void;
}

/**
 * Asks before a delete, remove or detach, and says what happens next. Cancel
 * has focus when it opens, so Enter never deletes by accident.
 */
export function ConfirmDestructiveDialog({
    open,
    title,
    description,
    confirmLabel,
    isProcessing,
    icon,
    onOpenChange,
    onConfirm,
}: IConfirmDestructiveDialogProps) {
    const cancelButton = useRef<HTMLButtonElement>(null);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                role="alertdialog"
                onOpenAutoFocus={(event) => {
                    event.preventDefault();
                    cancelButton.current?.focus();
                }}
            >
                <DestructiveDialogHeader
                    title={title}
                    description={description}
                    icon={icon}
                />
                <DialogFooter className="mt-2">
                    <Button
                        ref={cancelButton}
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                        disabled={isProcessing}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={onConfirm}
                        disabled={isProcessing}
                    >
                        {isProcessing ? <Spinner /> : null}
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
