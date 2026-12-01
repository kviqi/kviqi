import { PanelRight, Square } from 'lucide-react';
import { toast } from 'sonner';
import { TASK_SHEET_ICON_BUTTON_CLASS } from '@/components/containers/task-detail-panel.constants';
import { useTaskViewPreference } from '@/hooks/use-task-view-preference';

export interface ITaskViewSwitchButtonProps {
    /**
     * Switching reopens the task, so it waits until edits are saved and
     * comments or asks sent.
     */
    hasUnsavedChanges: boolean;
}

/**
 * "Open as side sheet" in the modal, "Open as modal" in the sheet. It changes
 * the saved choice from Settings → Interface, so later tasks open the same way.
 */
export function TaskViewSwitchButton({
    hasUnsavedChanges,
}: ITaskViewSwitchButtonProps) {
    const { taskViewPreference, updateTaskViewPreference } =
        useTaskViewPreference();
    const isModal = taskViewPreference === 'modal';
    const label = isModal ? 'Open as side sheet' : 'Open as modal';
    const Icon = isModal ? PanelRight : Square;

    const handleSwitch = (): void => {
        if (hasUnsavedChanges) {
            toast.info('Save or discard your changes first');

            return;
        }

        updateTaskViewPreference(isModal ? 'sheet' : 'modal');
    };

    return (
        <button
            type="button"
            onClick={handleSwitch}
            aria-label={label}
            title={label}
            className={`${TASK_SHEET_ICON_BUTTON_CLASS} max-sm:hidden`}
        >
            <Icon className="size-[17px]" aria-hidden />
        </button>
    );
}
