import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

export interface IDialogFormFooterProps {
    submitLabel: string;
    processing: boolean;
    canSubmit: boolean;
    onCancel(): void;
    /** Off where the footer is not inside a dialog card, such as at the foot of a sheet. */
    bleed?: boolean;
    className?: string;
}

/** Cancel, then the main button, along the bottom of a dialog form. */
export function DialogFormFooter({
    submitLabel,
    processing,
    canSubmit,
    onCancel,
    bleed = true,
    className,
}: IDialogFormFooterProps) {
    return (
        <DialogFooter bleed={bleed} className={className}>
            <Button
                type="button"
                variant="outline"
                onClick={onCancel}
                disabled={processing}
            >
                Cancel
            </Button>
            <Button type="submit" disabled={processing || !canSubmit}>
                {processing ? <Spinner /> : null}
                {submitLabel}
            </Button>
        </DialogFooter>
    );
}
