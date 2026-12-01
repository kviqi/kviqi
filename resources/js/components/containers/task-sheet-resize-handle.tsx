import { useRef } from 'react';
import type { PointerEvent } from 'react';
import {
    TASK_SHEET_MAX_WIDTH_PX,
    TASK_SHEET_MIN_WIDTH_PX,
} from '@/components/containers/task-detail-panel.constants';

export interface ITaskSheetResizeHandleProps {
    width: number;
    onResizeStart(): void;
    onResizeEnd(): void;
    onWidthChange(width: number): void;
    onWidthCommit(width: number): void;
}

/**
 * The sheet's left edge: drag it, or use the arrow keys, to change the
 * sheet's width. Hidden on phones, where the sheet fills the screen.
 */
export function TaskSheetResizeHandle({
    width,
    onResizeStart,
    onResizeEnd,
    onWidthChange,
    onWidthCommit,
}: ITaskSheetResizeHandleProps) {
    const dragStart = useRef<{
        pointerX: number;
        width: number;
        nextWidth: number;
    } | null>(null);

    const handlePointerDown = (event: PointerEvent<HTMLDivElement>): void => {
        event.preventDefault();
        event.currentTarget.setPointerCapture(event.pointerId);
        dragStart.current = {
            pointerX: event.clientX,
            width,
            nextWidth: width,
        };
        onResizeStart();
    };

    const handlePointerMove = (event: PointerEvent<HTMLDivElement>): void => {
        if (dragStart.current === null) {
            return;
        }

        const nextWidth =
            dragStart.current.width +
            (dragStart.current.pointerX - event.clientX);
        dragStart.current.nextWidth = nextWidth;
        onWidthChange(nextWidth);
    };

    const handlePointerUp = (event: PointerEvent<HTMLDivElement>): void => {
        if (dragStart.current === null) {
            return;
        }

        onWidthCommit(dragStart.current.nextWidth);
        dragStart.current = null;
        onResizeEnd();

        if (event.currentTarget.hasPointerCapture(event.pointerId)) {
            event.currentTarget.releasePointerCapture(event.pointerId);
        }
    };

    const nudge = (delta: number): void => {
        onWidthCommit(width + delta);
    };

    return (
        <div
            role="separator"
            aria-orientation="vertical"
            aria-label="Resize task sheet"
            aria-valuemin={TASK_SHEET_MIN_WIDTH_PX}
            aria-valuemax={TASK_SHEET_MAX_WIDTH_PX}
            aria-valuenow={width}
            tabIndex={0}
            className="absolute inset-y-0 left-0 z-20 w-2 cursor-col-resize touch-none hover:bg-foreground/15 focus-visible:bg-foreground/20 focus-visible:outline-none max-sm:hidden"
            onPointerDown={handlePointerDown}
            onPointerMove={handlePointerMove}
            onPointerUp={handlePointerUp}
            onPointerCancel={handlePointerUp}
            onKeyDown={(event) => {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    nudge(24);
                }

                if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    nudge(-24);
                }
            }}
        />
    );
}
