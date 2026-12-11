import { router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/runtimes';

type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;

export interface IRuntimeRenameDialogProps {
    /** The runtime to rename, or null while the dialog is closed. */
    runtime: TAgentRuntimeData | null;
    onClose(): void;
}

/** Renames a runtime, so it's easy to tell apart when picking where an agent runs. */
export function RuntimeRenameDialog({
    runtime,
    onClose,
}: IRuntimeRenameDialogProps) {
    return (
        <Dialog
            open={runtime !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Rename runtime</DialogTitle>
                    <DialogDescription>
                        The name you pick it by when an agent should run there,
                        such as Work laptop.
                    </DialogDescription>
                </DialogHeader>
                {runtime === null ? null : (
                    <RenameForm runtime={runtime} onClose={onClose} />
                )}
            </DialogContent>
        </Dialog>
    );
}

interface IRenameFormProps {
    runtime: TAgentRuntimeData;
    onClose(): void;
}

/** Mounted while the dialog is open, so it starts from the name as it is. */
function RenameForm({ runtime, onClose }: IRenameFormProps) {
    const [value, setValue] = useState(runtime.name);
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | undefined>();

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        router.patch(
            update.url(runtime.public_id),
            { name: value.trim() },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onSuccess: () => {
                    toast.success('Runtime renamed');
                    onClose();
                },
                onError: (errors) => setError(errors.name),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <form onSubmit={submit} className="grid gap-3.5">
            <DialogFormField label="Name" htmlFor="runtime-name" error={error}>
                <Input
                    id="runtime-name"
                    value={value}
                    onChange={(event) => setValue(event.target.value)}
                    maxLength={255}
                    autoFocus
                    required
                />
            </DialogFormField>
            <DialogFormFooter
                submitLabel="Rename"
                processing={processing}
                canSubmit={value.trim() !== '' && value.trim() !== runtime.name}
                onCancel={onClose}
            />
        </form>
    );
}
