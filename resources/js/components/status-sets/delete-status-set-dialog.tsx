import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import type { TStatusSetData } from '@/components/status-sets/types';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { destroy as destroyStatusSet } from '@/routes/status-sets';

export interface IDeleteStatusSetDialogProps {
    statusSet: TStatusSetData | null;
    open: boolean;
    onOpenChange(open: boolean): void;
    onSuccess?(): void;
}

export function DeleteStatusSetDialog({
    statusSet,
    open,
    onOpenChange,
    onSuccess,
}: IDeleteStatusSetDialogProps) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!statusSet) {
            return;
        }

        setIsDeleting(true);

        router.delete(destroyStatusSet.url(statusSet.key), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Status set deleted');
                onOpenChange(false);
                onSuccess?.();
            },
            onError: () => toast.error('Could not delete status set'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete status set?</DialogTitle>
                    <DialogDescription>
                        This will permanently delete
                        {statusSet ? (
                            <>
                                {' '}
                                <span className="font-medium text-foreground">
                                    {statusSet.name}
                                </span>
                            </>
                        ) : null}
                        . This cannot be undone if containers use it.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                        disabled={isDeleting}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={handleDelete}
                        disabled={isDeleting || !statusSet}
                    >
                        {isDeleting ? <Spinner /> : null}
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
