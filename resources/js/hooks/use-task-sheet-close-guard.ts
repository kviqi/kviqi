import { useCallback, useEffect, useState } from 'react';

export interface IUseTaskSheetCloseGuardReturn {
    unsavedDialogOpen: boolean;
    setUnsavedDialogOpen(open: boolean): void;
    /** Closes the sheet, or asks first while there is unsaved work. */
    requestClose(): void;
}

/**
 * Asks before closing a task that has unsaved edits or an unsent comment, and
 * registers that check with the sheet's frame (its X, Escape and overlay).
 */
export function useTaskSheetCloseGuard(
    hasUnsavedWork: boolean,
    onClose: () => void,
    onRegisterCloseRequest?: (handler: () => void) => void,
): IUseTaskSheetCloseGuardReturn {
    const [unsavedDialogOpen, setUnsavedDialogOpen] = useState(false);

    const requestClose = useCallback((): void => {
        if (hasUnsavedWork) {
            setUnsavedDialogOpen(true);
        } else {
            onClose();
        }
    }, [hasUnsavedWork, onClose]);

    useEffect(() => {
        onRegisterCloseRequest?.(requestClose);
    }, [requestClose, onRegisterCloseRequest]);

    return { unsavedDialogOpen, setUnsavedDialogOpen, requestClose };
}
