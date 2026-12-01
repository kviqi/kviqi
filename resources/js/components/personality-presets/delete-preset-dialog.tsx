import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { destroy as destroyPreset } from '@/routes/personality-presets';

type TPersonalityPresetData =
    App.Actions.PersonalityPreset.Data.PersonalityPresetData;

export interface IDeletePresetDialogProps {
    preset: TPersonalityPresetData | null;
    onOpenChange(open: boolean): void;
}

/** Asks before deleting one of the workspace's presets, and says what stays. */
export function DeletePresetDialog({
    preset,
    onOpenChange,
}: IDeletePresetDialogProps) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!preset?.public_id) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyPreset.url(preset.public_id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Preset deleted');
                onOpenChange(false);
            },
            onError: () => toast.error('Could not delete the preset'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <ConfirmDestructiveDialog
            open={preset !== null}
            onOpenChange={onOpenChange}
            title={`Delete ${preset?.name ?? 'this preset'}?`}
            description="Agents made from it keep their instructions. This cannot be undone."
            confirmLabel="Delete preset"
            isProcessing={isDeleting}
            onConfirm={handleDelete}
        />
    );
}
