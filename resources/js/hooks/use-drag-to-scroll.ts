import { useEffect, useRef, useState } from 'react';
import type { RefObject } from 'react';

/** How far the mouse moves (in pixels) before a press becomes a pan. */
const DRAG_THRESHOLD_PX = 4;

/**
 * Presses on these keep their own meaning (open, type, drag a card), so they
 * never start a pan.
 */
const INTERACTIVE_SELECTOR = [
    'a',
    'button',
    'input',
    'textarea',
    'select',
    'label',
    '[contenteditable]',
    '[role="button"]',
    '[role="textbox"]',
    '[data-no-drag-scroll]',
].join(',');

/**
 * Whether a press lands on the element's own scrollbar, below its content
 * box, which keeps dragging the scrollbar as it was.
 */
function isOnScrollbar(element: HTMLElement, event: PointerEvent): boolean {
    const { top } = element.getBoundingClientRect();

    return event.clientY >= top + element.clientTop + element.clientHeight;
}

export interface IDragToScroll {
    /** Put on the element that scrolls sideways. */
    scrollRef: RefObject<HTMLDivElement | null>;
    /** True while the mouse is panning the element. */
    isPanning: boolean;
}

/**
 * Lets a mouse pan a sideways-scrolling element by pressing on its empty
 * space and dragging, so you need not reach the scrollbar at its bottom.
 * Touch and pens already scroll natively, and presses on cards, buttons and
 * fields are left alone.
 */
export function useDragToScroll(): IDragToScroll {
    const scrollRef = useRef<HTMLDivElement>(null);
    const [isPanning, setIsPanning] = useState(false);

    useEffect(() => {
        const element = scrollRef.current;

        if (element === null) {
            return;
        }

        const scrollArea: HTMLDivElement = element;
        let pointerId: number | null = null;
        let startX = 0;
        let startScrollLeft = 0;
        let hasMoved = false;
        let previousUserSelect = '';

        function swallowClick(event: MouseEvent): void {
            event.preventDefault();
            event.stopPropagation();
        }

        function stop(): void {
            window.removeEventListener('pointermove', onPointerMove);
            window.removeEventListener('pointerup', onPointerUp);
            window.removeEventListener('pointercancel', onPointerUp);

            if (hasMoved) {
                document.body.style.userSelect = previousUserSelect;
                // The click that ends a pan should not open what lies under it.
                window.addEventListener('click', swallowClick, {
                    capture: true,
                    once: true,
                });
                window.setTimeout(
                    () =>
                        window.removeEventListener('click', swallowClick, {
                            capture: true,
                        }),
                    0,
                );
                setIsPanning(false);
            }

            pointerId = null;
            hasMoved = false;
        }

        function onPointerMove(event: PointerEvent): void {
            if (event.pointerId !== pointerId) {
                return;
            }

            // A browser can miss the release, say after a scrollbar drag, so
            // a move with the button up ends the pan.
            if ((event.buttons & 1) === 0) {
                stop();

                return;
            }

            const distance = event.clientX - startX;

            if (!hasMoved) {
                if (Math.abs(distance) < DRAG_THRESHOLD_PX) {
                    return;
                }

                hasMoved = true;
                previousUserSelect = document.body.style.userSelect;
                document.body.style.userSelect = 'none';
                window.getSelection()?.removeAllRanges();
                setIsPanning(true);
            }

            event.preventDefault();
            scrollArea.scrollLeft = startScrollLeft - distance;
        }

        function onPointerUp(event: PointerEvent): void {
            if (event.pointerId === pointerId) {
                stop();
            }
        }

        function onPointerDown(event: PointerEvent): void {
            if (
                event.pointerType !== 'mouse' ||
                event.button !== 0 ||
                pointerId !== null ||
                scrollArea.scrollWidth <= scrollArea.clientWidth
            ) {
                return;
            }

            const target = event.target;

            if (
                target instanceof Element &&
                target.closest(INTERACTIVE_SELECTOR) !== null
            ) {
                return;
            }

            if (isOnScrollbar(scrollArea, event)) {
                return;
            }

            pointerId = event.pointerId;
            startX = event.clientX;
            startScrollLeft = scrollArea.scrollLeft;
            hasMoved = false;
            window.addEventListener('pointermove', onPointerMove);
            window.addEventListener('pointerup', onPointerUp);
            window.addEventListener('pointercancel', onPointerUp);
        }

        scrollArea.addEventListener('pointerdown', onPointerDown);

        return () => {
            scrollArea.removeEventListener('pointerdown', onPointerDown);

            if (pointerId !== null) {
                stop();
            }
        };
    }, []);

    return { scrollRef, isPanning };
}
