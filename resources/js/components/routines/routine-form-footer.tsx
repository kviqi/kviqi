import { DialogFormFooter } from '@/components/dialog-form-footer';
import type { IDialogFormFooterProps } from '@/components/dialog-form-footer';

/** Cancel, then the main button, along the bottom of the routine sheet. */
export function RoutineFormFooter(
    props: Omit<IDialogFormFooterProps, 'bleed' | 'className'>,
) {
    return <DialogFormFooter {...props} bleed={false} className="mt-0 px-4" />;
}
