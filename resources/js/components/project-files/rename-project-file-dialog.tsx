import type { FormEvent } from 'react';
import { useState } from 'react';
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

export interface IRenameProjectFileDialogProps {
    name: string;
    open: boolean;
    onOpenChange(open: boolean): void;
    processing: boolean;
    error?: string;
    onRename(name: string): void;
}

/** Gives a file a new name; its versions and text stay. */
export function RenameProjectFileDialog({
    name,
    open,
    onOpenChange,
    processing,
    error,
    onRename,
}: IRenameProjectFileDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Rename file</DialogTitle>
                    <DialogDescription>
                        Its versions and what kviqi read from it stay.
                    </DialogDescription>
                </DialogHeader>
                {open ? (
                    <RenameForm
                        name={name}
                        processing={processing}
                        error={error}
                        onRename={onRename}
                        onCancel={() => onOpenChange(false)}
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}

interface IRenameFormProps {
    name: string;
    processing: boolean;
    error?: string;
    onRename(name: string): void;
    onCancel(): void;
}

/** Mounted while the dialog is open, so it starts from the name as it is. */
function RenameForm({
    name,
    processing,
    error,
    onRename,
    onCancel,
}: IRenameFormProps) {
    const [value, setValue] = useState(name);

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        onRename(value.trim());
    };

    return (
        <form onSubmit={submit} className="grid gap-3.5">
            <DialogFormField label="Name" htmlFor="file-name" error={error}>
                <Input
                    id="file-name"
                    value={value}
                    onChange={(event) => setValue(event.target.value)}
                    autoFocus
                    required
                />
            </DialogFormField>
            <DialogFormFooter
                submitLabel="Rename"
                processing={processing}
                canSubmit={value.trim() !== '' && value.trim() !== name}
                onCancel={onCancel}
            />
        </form>
    );
}
