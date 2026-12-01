import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import type { TRepositoryData } from '@/components/repositories/repository-form-dialog';
import { destroy as destroyRepository } from '@/routes/repositories';

export interface IDeleteRepositoryDialogProps {
    repository: TRepositoryData | null;
    onOpenChange(open: boolean): void;
}

export function DeleteRepositoryDialog({
    repository,
    onOpenChange,
}: IDeleteRepositoryDialogProps) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!repository) {
            return;
        }

        setIsDeleting(true);

        router.delete(destroyRepository.url(repository.public_id), {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
            onError: () => toast.error('Could not delete the repository'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <ConfirmDestructiveDialog
            open={repository !== null}
            title={`Delete ${repository?.name ?? 'repository'}?`}
            description="It is unlinked from its containers and its commands are removed. Pull requests already on tasks stay. This cannot be undone."
            confirmLabel="Delete"
            isProcessing={isDeleting}
            onOpenChange={onOpenChange}
            onConfirm={handleDelete}
        />
    );
}
