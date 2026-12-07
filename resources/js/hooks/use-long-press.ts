import { useCallback, useEffect, useRef } from 'react';
import type { PointerEvent, TouchEvent } from 'react';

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

export interface ILongPressPointerHandlers {
    onPointerDown(event: PointerEvent): void;
    onPointerMove(event: PointerEvent): void;
    onPointerUp(): void;
    onPointerCancel(): void;
}

export interface ILongPressOptions {
    /** How far the finger may drift before the press is off; 10px by default. */
    tolerancePx?: number;
}

export interface ILongPress {
    /** Spread on the element that listens for the press. */
    handlers: ILongPressHandlers;
    /**
     * The same, as pointer events, for an element that already listens to
     * them (such as a drag handle). Only touch pointers press.
     */
    pointerHandlers: ILongPressPointerHandlers;
    /**
     * Call from the element's `contextmenu` handler. Android also fires
     * `contextmenu` for a long press: this stops the pending press so the
     * menu opens once, and returns true when the press already opened it.
     */
    claimContextMenu(): boolean;
    /** Call from the click that ends the press: true, once, when it fired. */
    consumePress(): boolean;
    /** Calls off a pending press, such as when a drag starts; stable across renders. */
    cancel(): void;
}

type TPoint = { x: number; y: number };

/**
 * Calls `onLongPress` with the touch point when a finger rests on an element,
 * for the menus phones have no right-click for. Scrolling cancels it.
 */
export function useLongPress(
    onLongPress: (point: TPoint) => void,
    { tolerancePx = MOVE_TOLERANCE_PX }: ILongPressOptions = {},
): ILongPress {
    const timerRef = useRef<number | null>(null);
    const startRef = useRef<TPoint | null>(null);
    const firedRef = useRef(false);

    const cancel = useCallback((): void => {
        if (timerRef.current !== null) {
            window.clearTimeout(timerRef.current);
            timerRef.current = null;
        }
    }, []);

    useEffect(() => cancel, [cancel]);

    const start = (point: TPoint): void => {
        startRef.current = point;
        cancel();
        timerRef.current = window.setTimeout(() => {
            timerRef.current = null;
            firedRef.current = true;
            onLongPress(point);
        }, LONG_PRESS_MS);
    };

    const move = (point: TPoint): void => {
        const from = startRef.current;

        if (
            from === null ||
            Math.hypot(point.x - from.x, point.y - from.y) > tolerancePx
        ) {
            cancel();
        }
    };

    return {
        handlers: {
            onTouchStart: (event) => {
                const touch = event.touches[0];
                firedRef.current = false;

                if (event.touches.length !== 1 || touch === undefined) {
                    cancel();

                    return;
                }

                start({ x: touch.clientX, y: touch.clientY });
            },
            onTouchMove: (event) => {
                const touch = event.touches[0];

                if (touch === undefined) {
                    cancel();

                    return;
                }

                move({ x: touch.clientX, y: touch.clientY });
            },
            onTouchEnd: cancel,
            onTouchCancel: cancel,
        },
        pointerHandlers: {
            onPointerDown: (event) => {
                firedRef.current = false;
                cancel();

                if (event.pointerType === 'touch' && event.isPrimary) {
                    start({ x: event.clientX, y: event.clientY });
                }
            },
            onPointerMove: (event) => {
                if (timerRef.current !== null) {
                    move({ x: event.clientX, y: event.clientY });
                }
            },
            onPointerUp: cancel,
            onPointerCancel: cancel,
        },
        claimContextMenu: () => {
            cancel();

            return firedRef.current;
        },
        consumePress: () => {
            cancel();
            const fired = firedRef.current;
            firedRef.current = false;

            return fired;
        },
        cancel,
    };
}
