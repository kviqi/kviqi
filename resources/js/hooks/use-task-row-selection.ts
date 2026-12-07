import { useEffect, useRef } from 'react';
import type { MouseEvent, PointerEvent } from 'react';
import { useTaskRowSelectionState } from '@/components/containers/task-selection-context';
import { useLongPress } from '@/hooks/use-long-press';

/**
 * How far a finger may wander and still long-press: under the list's drag
 * distance (6px), so a press that moves far enough to drag never selects.
 */
const LONG_PRESS_TOLERANCE_PX = 5;

export interface ITaskRowSelection {
    canSelect: boolean;
    isSelected: boolean;
    /** Something in the list is selected, so every box shows. */
    isSelecting: boolean;
    toggle(options: { shiftKey: boolean }): void;
    /** Starts a long-press on a touch screen. */
    onPointerDown(event: PointerEvent<HTMLElement>): void;
    onPointerMove(event: PointerEvent<HTMLElement>): void;
    onPointerEnd(): void;
    /** Keeps a touch screen's long-press menu from opening over the row. */
    onContextMenu(event: MouseEvent<HTMLElement>): void;
    /** True when the click was the end of a long-press or a tap that selects. */
    handlesClick(event: MouseEvent<HTMLElement>): boolean;
}

/**
 * A list row's part in the selection. On a touch screen a long-press selects
 * the row, and once anything is selected a tap selects instead of opening.
 * A drag of the row (`isDragging`) calls off a long-press under way.
 */
export function useTaskRowSelection(
    taskPublicId: string,
    canSelectRow: boolean,
    isDragging = false,
): ITaskRowSelection {
    const state = useTaskRowSelectionState(taskPublicId);
    const lastPointerType = useRef<string>('mouse');
    const canSelect = canSelectRow && state !== null;
    const isSelecting = state?.isSelecting ?? false;
    const longPress = useLongPress(
        () => {
            state?.toggle(taskPublicId);
            navigator.vibrate?.(10);
        },
        { tolerancePx: LONG_PRESS_TOLERANCE_PX },
    );
    const { cancel: cancelLongPress } = longPress;

    useEffect(() => {
        if (isDragging) {
            cancelLongPress();
        }
    }, [isDragging, cancelLongPress]);

    return {
        canSelect,
        isSelected: canSelect && state.isSelected,
        isSelecting,
        toggle: ({ shiftKey }) =>
            state?.toggle(taskPublicId, { range: shiftKey }),
        onPointerDown: (event) => {
            lastPointerType.current = event.pointerType;

            if (canSelect) {
                longPress.pointerHandlers.onPointerDown(event);
            }
        },
        onPointerMove: longPress.pointerHandlers.onPointerMove,
        onPointerEnd: longPress.cancel,
        onContextMenu: (event) => {
            if (canSelect && lastPointerType.current === 'touch') {
                event.preventDefault();
            }
        },
        handlesClick: (event) => {
            if (longPress.consumePress()) {
                event.preventDefault();

                return true;
            }

            if (
                canSelect &&
                isSelecting &&
                lastPointerType.current === 'touch'
            ) {
                state.toggle(taskPublicId);

                return true;
            }

            return false;
        },
    };
}
