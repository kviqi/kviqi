import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export interface ITaskUnsavedChangesDialogProps {
    open: boolean;
    isSaving: boolean;
    canSave: boolean;
    onOpenChange(open: boolean): void;
    onSave(): void;
    onDiscard(): void;
}

export function TaskUnsavedChangesDialog({
    open,
    isSaving,
    canSave,
    onOpenChange,
    onSave,
    onDiscard,
}: ITaskUnsavedChangesDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                showCloseButton={false}
                className="z-[70] max-w-md"
                overlayClassName="z-[70]"
            >
                <DialogHeader>
                    <DialogTitle>Unsaved changes</DialogTitle>
                    <DialogDescription>
                        You have unsaved changes to this task. Would you like to
                        save them before closing?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter className="gap-2 sm:justify-end">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => onOpenChange(false)}
                        disabled={isSaving}
                    >
                        Keep editing
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onDiscard}
                        disabled={isSaving}
                    >
                        Discard
                    </Button>
                    <Button
                        type="button"
                        onClick={onSave}
                        disabled={isSaving || !canSave}
                    >
                        {isSaving ? 'Saving...' : 'Save changes'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
