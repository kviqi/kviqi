import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import type { TStatusData } from '@/components/status-sets/types';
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
import { destroy as destroyStatus } from '@/routes/statuses';

export interface IDeleteStatusDialogProps {
    status: TStatusData | null;
    open: boolean;
    onOpenChange(open: boolean): void;
}

export function DeleteStatusDialog({
    status,
    open,
    onOpenChange,
}: IDeleteStatusDialogProps) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!status) {
            return;
        }

        setIsDeleting(true);

        router.delete(destroyStatus.url(status.key), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Status deleted');
                onOpenChange(false);
            },
            onError: () => toast.error('Could not delete status'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete status?</DialogTitle>
                    <DialogDescription>
                        This will permanently delete
                        {status ? (
                            <>
                                {' '}
                                <span className="font-medium text-foreground">
                                    {status.name}
                                </span>
                            </>
                        ) : null}
                        . This cannot be undone.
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
                        disabled={isDeleting || !status}
                    >
                        {isDeleting ? <Spinner /> : null}
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
