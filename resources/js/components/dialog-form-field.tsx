import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { FORM_INPUT_SIZE_CLASS } from '@/lib/form-field-classes';
import { cn } from '@/lib/utils';

export interface IDialogFormFieldProps {
    label: string;
    htmlFor: string;
    /** A short line under the label, such as "Leave empty for the default". */
    hint?: string;
    error?: string;
    children: ReactNode;
}

/** A field in a dialog form: its label above, an optional hint, and its error below. */
export function DialogFormField({
    label,
    htmlFor,
    hint,
    error,
    children,
}: IDialogFormFieldProps) {
    return (
        <div className={cn('grid gap-1.5', FORM_INPUT_SIZE_CLASS)}>
            <Label htmlFor={htmlFor} className="text-[13px] font-semibold">
                {label}
            </Label>
            {hint ? (
                <span className="-mt-1 text-[12.5px] text-muted-foreground">
                    {hint}
                </span>
            ) : null}
            {children}
            <InputError message={error} />
        </div>
    );
}
