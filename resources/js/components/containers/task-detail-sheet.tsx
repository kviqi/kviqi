import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    TASK_DETAIL_NESTED_CONTENT_CLASS,
    TASK_DETAIL_NESTED_OVERLAY_CLASS,
    TASK_DETAIL_PANEL_BEHIND_NESTED_SHIFT_CLASS,
    TASK_DETAIL_PANEL_LAYER_TRANSITION_CLASS,
    TASK_DETAIL_PHONE_FULL_SCREEN_CLASS,
    TASK_SHEET_MAX_WIDTH_PX,
} from '@/components/containers/task-detail-panel.constants';
import { TaskSheetResizeHandle } from '@/components/containers/task-sheet-resize-handle';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useTaskSheetWidth } from '@/hooks/use-task-sheet-width';
import { cn } from '@/lib/utils';

export interface ITaskDetailSheetProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** The task's title for screen readers, or null before a task is chosen. */
    title: string | null;
    /** A subtask opened over its parent. */
    nested: boolean;
    /** A subtask is open over this one, so it widens a little behind it. */
    isBehindNestedLayer: boolean;
    children: ReactNode;
}

/**
 * The task as a side sheet on the right, 1080px wide by default and
 * resizable by its left edge; full screen on phones.
 */
export function TaskDetailSheet({
    open,
    onOpenChange,
    title,
    nested,
    isBehindNestedLayer,
    children,
}: ITaskDetailSheetProps) {
    const { width, setWidth, previewWidth } = useTaskSheetWidth();
    const [isResizing, setIsResizing] = useState(false);

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                overlayClassName={
                    nested ? TASK_DETAIL_NESTED_OVERLAY_CLASS : undefined
                }
                showCloseButton={false}
                className={cn(
                    'flex h-full min-h-0 w-auto flex-col gap-0 overflow-hidden border-border p-0 sm:max-w-none',
                    isResizing
                        ? 'transition-none'
                        : TASK_DETAIL_PANEL_LAYER_TRANSITION_CLASS,
                    nested && TASK_DETAIL_NESTED_CONTENT_CLASS,
                    isBehindNestedLayer &&
                        TASK_DETAIL_PANEL_BEHIND_NESTED_SHIFT_CLASS,
                    TASK_DETAIL_PHONE_FULL_SCREEN_CLASS,
                )}
                style={{
                    width: isBehindNestedLayer
                        ? `calc(${width}px + 1cm)`
                        : width,
                    maxWidth: isBehindNestedLayer
                        ? `calc(${TASK_SHEET_MAX_WIDTH_PX}px + 1cm)`
                        : TASK_SHEET_MAX_WIDTH_PX,
                }}
            >
                <TaskSheetResizeHandle
                    width={width}
                    onResizeStart={() => setIsResizing(true)}
                    onResizeEnd={() => setIsResizing(false)}
                    onWidthChange={previewWidth}
                    onWidthCommit={setWidth}
                />
                {title !== null ? (
                    <SheetHeader className="sr-only">
                        <SheetTitle>{title}</SheetTitle>
                        <SheetDescription>
                            View and edit task details
                        </SheetDescription>
                    </SheetHeader>
                ) : null}
                {children}
            </SheetContent>
        </Sheet>
    );
}
