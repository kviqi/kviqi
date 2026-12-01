import { useId, useRef, useState } from 'react';
import { TaskDetailModal } from '@/components/containers/task-detail-modal';
import { TaskDetailPanel } from '@/components/containers/task-detail-panel';
import { TaskDetailSheet } from '@/components/containers/task-detail-sheet';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import { useTaskViewPreference } from '@/hooks/use-task-view-preference';

export interface ITaskDetailProps {
    task: TContainerTaskData | null;
    container: TContainerData;
    open: boolean;
    onOpenChange(open: boolean): void;
    nested?: boolean;
    onCloseRequest?(): void;
    onRegisterCloseRequest?(handler: () => void): void;
}

/**
 * A task's details, in a side sheet or a centered modal as the person chose
 * in Settings → Interface. Both show the same panel; only the frame differs.
 * Closing asks first when there are unsaved edits.
 */
export function TaskDetail({
    task,
    container,
    open,
    onOpenChange,
    nested = false,
    onCloseRequest,
    onRegisterCloseRequest,
}: ITaskDetailProps) {
    const { taskViewPreference } = useTaskViewPreference();
    const titleId = useId();
    const descriptionId = useId();
    const internalCloseRequestRef = useRef<() => void>(() =>
        onOpenChange(false),
    );
    const [isNestedLayerOpen, setIsNestedLayerOpen] = useState(false);
    const isBehindNestedLayer = !nested && isNestedLayerOpen;

    const handleOpenChange = (nextOpen: boolean): void => {
        if (nextOpen) {
            onOpenChange(true);

            return;
        }

        if (onCloseRequest) {
            onCloseRequest();
        } else {
            internalCloseRequestRef.current();
        }
    };

    const handleRegisterCloseRequest = (handler: () => void): void => {
        if (onRegisterCloseRequest) {
            onRegisterCloseRequest(handler);

            return;
        }

        internalCloseRequestRef.current = handler;
    };

    const panel = task ? (
        <TaskDetailPanel
            task={task}
            container={container}
            onClose={() => onOpenChange(false)}
            onRegisterCloseRequest={handleRegisterCloseRequest}
            onNestedLayerChange={nested ? undefined : setIsNestedLayerOpen}
            titleId={titleId}
            descriptionId={descriptionId}
        />
    ) : null;

    if (taskViewPreference === 'modal') {
        return (
            <TaskDetailModal
                open={open}
                onOpenChange={handleOpenChange}
                titleId={titleId}
                descriptionId={descriptionId}
                nested={nested}
                isBehindNestedLayer={isBehindNestedLayer}
            >
                {panel}
            </TaskDetailModal>
        );
    }

    return (
        <TaskDetailSheet
            open={open}
            onOpenChange={handleOpenChange}
            title={task?.title ?? null}
            nested={nested}
            isBehindNestedLayer={isBehindNestedLayer}
        >
            {panel}
        </TaskDetailSheet>
    );
}
