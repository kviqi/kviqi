import { Link2, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { ContainerDot } from '@/components/containers/container-dot';
import { TASK_SHEET_ICON_BUTTON_CLASS } from '@/components/containers/task-detail-panel.constants';
import { TaskTypeIcon } from '@/components/containers/task-type-icon';
import { TASK_TYPE_LABELS } from '@/components/containers/task-type-options';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import { copyWithToast } from '@/hooks/use-clipboard';
import { show as showTask } from '@/routes/tasks';

export interface ITaskSheetTopLineProps {
    taskPublicId: string;
    type: TContainerTaskData['type'];
    container: TContainerData;
    /** The "…" menu of less frequent actions. */
    moreMenu: ReactNode;
    /** Switches between the side sheet and the modal. */
    viewSwitch: ReactNode;
    onClose(): void;
}

/**
 * Where the task lives (container / type), then copy link, more, the sheet or
 * modal switch, and close.
 */
export function TaskSheetTopLine({
    taskPublicId,
    type,
    container,
    moreMenu,
    viewSwitch,
    onClose,
}: ITaskSheetTopLineProps) {
    const handleCopyTaskLink = (): void => {
        void copyWithToast(
            `${window.location.origin}${showTask.url({ task: taskPublicId })}`,
            'Task link',
        );
    };

    return (
        <div className="flex items-center gap-2 text-[13px] text-muted-foreground">
            <span className="inline-flex min-w-0 items-center gap-1.5">
                <ContainerDot publicId={container.public_id} />
                <span className="truncate">{container.name}</span>
            </span>
            <span aria-hidden className="text-muted-foreground/50">
                /
            </span>
            <span className="inline-flex shrink-0 items-center gap-1.5">
                <TaskTypeIcon type={type} className="size-3.5" />
                {TASK_TYPE_LABELS[type]}
            </span>
            <span className="flex-1" />
            <button
                type="button"
                onClick={handleCopyTaskLink}
                aria-label="Copy link to this task"
                title="Copy link"
                className={TASK_SHEET_ICON_BUTTON_CLASS}
            >
                <Link2 className="size-[17px]" aria-hidden />
            </button>
            {moreMenu}
            {viewSwitch}
            <button
                type="button"
                onClick={onClose}
                aria-label="Close task details"
                className={TASK_SHEET_ICON_BUTTON_CLASS}
            >
                <X className="size-[18px]" aria-hidden />
            </button>
        </div>
    );
}
