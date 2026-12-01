import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export interface ITaskSheetChangedElsewhereNoticeProps {
    onDiscardEditsForLatest(): void;
}

export function TaskSheetChangedElsewhereNotice({
    onDiscardEditsForLatest,
}: ITaskSheetChangedElsewhereNoticeProps) {
    const [confirmOpen, setConfirmOpen] = useState(false);

    return (
        <>
            <div
                role="status"
                className="flex items-center justify-between gap-3 border-b border-border bg-muted px-4 py-2 text-sm text-muted-foreground"
            >
                <span>
                    This task was changed elsewhere, including fields you
                    edited.
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setConfirmOpen(true)}
                >
                    Load latest
                </Button>
            </div>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent
                    showCloseButton={false}
                    className="z-[70] max-w-md"
                    overlayClassName="z-[70]"
                >
                    <DialogHeader>
                        <DialogTitle>Load the latest version?</DialogTitle>
                        <DialogDescription>
                            Your unsaved edits to this task will be discarded.
                            This cannot be undone.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setConfirmOpen(false)}
                        >
                            Keep my edits
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={() => {
                                setConfirmOpen(false);
                                onDiscardEditsForLatest();
                            }}
                        >
                            Discard and load latest
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
