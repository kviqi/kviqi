import type { ReactNode } from 'react';
import {
    TASK_DETAIL_MODAL_HEIGHT_CLASS,
    TASK_DETAIL_MODAL_WIDTH_BEHIND_NESTED_CLASS,
    TASK_DETAIL_MODAL_WIDTH_CLASS,
    TASK_DETAIL_NESTED_CONTENT_CLASS,
    TASK_DETAIL_NESTED_OVERLAY_CLASS,
    TASK_DETAIL_PANEL_LAYER_TRANSITION_CLASS,
    TASK_DETAIL_PHONE_FULL_SCREEN_CLASS,
} from '@/components/containers/task-detail-panel.constants';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

export interface ITaskDetailModalProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    titleId: string;
    descriptionId: string;
    /** A subtask opened over its parent. */
    nested: boolean;
    /** A subtask is open over this one, so it widens a little behind it. */
    isBehindNestedLayer: boolean;
    children: ReactNode;
}

/** The task as a centered modal, 1240px wide; full screen on phones. */
export function TaskDetailModal({
    open,
    onOpenChange,
    titleId,
    descriptionId,
    nested,
    isBehindNestedLayer,
    children,
}: ITaskDetailModalProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                aria-labelledby={titleId}
                aria-describedby={descriptionId}
                overlayClassName={
                    nested ? TASK_DETAIL_NESTED_OVERLAY_CLASS : undefined
                }
                showCloseButton={false}
                className={cn(
                    'flex min-h-0 flex-col gap-0 overflow-hidden rounded-[14px] p-0 sm:max-w-none',
                    TASK_DETAIL_MODAL_HEIGHT_CLASS,
                    TASK_DETAIL_PANEL_LAYER_TRANSITION_CLASS,
                    nested && TASK_DETAIL_NESTED_CONTENT_CLASS,
                    isBehindNestedLayer
                        ? TASK_DETAIL_MODAL_WIDTH_BEHIND_NESTED_CLASS
                        : TASK_DETAIL_MODAL_WIDTH_CLASS,
                    TASK_DETAIL_PHONE_FULL_SCREEN_CLASS,
                )}
            >
                {children}
            </DialogContent>
        </Dialog>
    );
}
