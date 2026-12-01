import { useEffect, useRef } from 'react';
import type { TouchEvent } from 'react';

/** How long a finger rests before it counts as a long press. */
const LONG_PRESS_MS = 500;

/** How far a finger may drift (in pixels) before it counts as a scroll. */
const MOVE_TOLERANCE_PX = 10;

export interface ILongPressHandlers {
    onTouchStart(event: TouchEvent): void;
    onTouchMove(event: TouchEvent): void;
    onTouchEnd(): void;
    onTouchCancel(): void;
}

export interface ILongPress {
    /** Spread on the element that listens for the press. */
    handlers: ILongPressHandlers;
    /**
     * Call from the element's `contextmenu` handler. Android also fires
     * `contextmenu` for a long press: this stops the pending press so the
     * menu opens once, and returns true when the press already opened it.
     */
    claimContextMenu(): boolean;
}

/**
 * Calls `onLongPress` with the touch point when a finger rests on an element,
 * for the menus phones have no right-click for. Scrolling cancels it.
 */
export function useLongPress(
    onLongPress: (point: { x: number; y: number }) => void,
): ILongPress {
    const timerRef = useRef<number | null>(null);
    const startRef = useRef<{ x: number; y: number } | null>(null);
    const firedRef = useRef(false);

    const cancel = (): void => {
        if (timerRef.current !== null) {
            window.clearTimeout(timerRef.current);
            timerRef.current = null;
        }
    };

    useEffect(() => cancel, []);

    return {
        handlers: {
            onTouchStart: (event) => {
                const touch = event.touches[0];
                firedRef.current = false;

                if (event.touches.length !== 1 || touch === undefined) {
                    cancel();

                    return;
                }

                const point = { x: touch.clientX, y: touch.clientY };
                startRef.current = point;
                cancel();
                timerRef.current = window.setTimeout(() => {
                    timerRef.current = null;
                    firedRef.current = true;
                    onLongPress(point);
                }, LONG_PRESS_MS);
            },
            onTouchMove: (event) => {
                const touch = event.touches[0];
                const start = startRef.current;

                if (
                    touch === undefined ||
                    start === null ||
                    Math.hypot(
                        touch.clientX - start.x,
                        touch.clientY - start.y,
                    ) > MOVE_TOLERANCE_PX
                ) {
                    cancel();
                }
            },
            onTouchEnd: cancel,
            onTouchCancel: cancel,
        },
        claimContextMenu: () => {
            cancel();

            return firedRef.current;
        },
    };
}
