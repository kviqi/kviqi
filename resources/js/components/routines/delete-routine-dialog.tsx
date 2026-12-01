import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { useRoutineActions } from '@/hooks/use-routine-actions';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IDeleteRoutineDialogProps {
    routine: TRoutineData;
    open: boolean;
    onOpenChange(open: boolean): void;
}

/** Asks before deleting a routine, and says what stays. */
export function DeleteRoutineDialog({
    routine,
    open,
    onOpenChange,
}: IDeleteRoutineDialogProps) {
    const { pending, act } = useRoutineActions(routine.public_id);

    return (
        <ConfirmDestructiveDialog
            open={open}
            onOpenChange={onOpenChange}
            title={`Delete ${routine.name}?`}
            description="It stops running. The answers and changes its runs made stay where they are. This cannot be undone."
            confirmLabel="Delete routine"
            isProcessing={pending === 'delete'}
            onConfirm={() => act('delete', () => onOpenChange(false))}
        />
    );
}
