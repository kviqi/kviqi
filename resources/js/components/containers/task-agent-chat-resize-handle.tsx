import { useRef } from 'react';
import type { PointerEvent } from 'react';
import {
    TASK_AGENT_CHAT_MAX_WIDTH_PX,
    TASK_AGENT_CHAT_MIN_WIDTH_PX,
    useTaskAgentChatWidth,
} from '@/hooks/use-task-agent-chat-width';

/** How far an arrow key moves the edge. */
const KEYBOARD_STEP_PX = 24;

/**
 * The chat panel's left edge beside the list: drag it, or use the arrow
 * keys, to change the panel's width. Only on wide screens, where the panel
 * sits beside the list.
 */
export function TaskAgentChatResizeHandle() {
    const { width, setWidth, previewWidth } = useTaskAgentChatWidth();
    const dragRef = useRef<{ pointerX: number; width: number } | null>(null);

    const handlePointerDown = (event: PointerEvent<HTMLDivElement>): void => {
        event.preventDefault();
        event.currentTarget.setPointerCapture(event.pointerId);
        dragRef.current = { pointerX: event.clientX, width };
    };

    const widthAt = (event: PointerEvent<HTMLDivElement>): number | null =>
        dragRef.current === null
            ? null
            : dragRef.current.width +
              (dragRef.current.pointerX - event.clientX);

    const handlePointerMove = (event: PointerEvent<HTMLDivElement>): void => {
        const nextWidth = widthAt(event);

        if (nextWidth !== null) {
            previewWidth(nextWidth);
        }
    };

    const handlePointerUp = (event: PointerEvent<HTMLDivElement>): void => {
        const nextWidth = widthAt(event);

        if (nextWidth === null) {
            return;
        }

        setWidth(nextWidth);
        dragRef.current = null;

        if (event.currentTarget.hasPointerCapture(event.pointerId)) {
            event.currentTarget.releasePointerCapture(event.pointerId);
        }
    };

    return (
        <div
            role="separator"
            aria-orientation="vertical"
            aria-label="Resize chat panel"
            aria-valuemin={TASK_AGENT_CHAT_MIN_WIDTH_PX}
            aria-valuemax={TASK_AGENT_CHAT_MAX_WIDTH_PX}
            aria-valuenow={width}
            tabIndex={0}
            className="absolute inset-y-0 -left-1 z-30 hidden w-2 cursor-col-resize touch-none hover:bg-foreground/15 focus-visible:bg-foreground/20 focus-visible:outline-none lg:block"
            onPointerDown={handlePointerDown}
            onPointerMove={handlePointerMove}
            onPointerUp={handlePointerUp}
            onPointerCancel={handlePointerUp}
            onKeyDown={(event) => {
                if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                    event.preventDefault();
                    setWidth(
                        width +
                            (event.key === 'ArrowLeft'
                                ? KEYBOARD_STEP_PX
                                : -KEYBOARD_STEP_PX),
                    );
                }
            }}
        />
    );
}
