import { useLayoutEffect, useRef } from 'react';
import type { RefObject } from 'react';

/** The nearest ancestor that clips what overflows it, such as a scroll area. */
function clippingAncestorOf(element: HTMLElement): HTMLElement | null {
    let ancestor = element.parentElement;

    while (ancestor !== null) {
        const { overflowY } = window.getComputedStyle(ancestor);

        if (overflowY !== 'visible') {
            return ancestor;
        }

        ancestor = ancestor.parentElement;
    }

    return null;
}

/**
 * For a list that opens upward over its anchor (its parent): when the area
 * that clips it has too little room above and more below, it sets
 * `data-side="bottom"` on the list, which its classes use to open downward.
 * `measureKey` re-measures when the list's height may have changed.
 */
export function useFlipWhenClipped<TElement extends HTMLElement>(
    measureKey: unknown,
): RefObject<TElement | null> {
    const listRef = useRef<TElement>(null);

    useLayoutEffect(() => {
        const list = listRef.current;
        const anchor = list?.parentElement;

        if (!list || !anchor) {
            return;
        }

        const anchorRect = anchor.getBoundingClientRect();
        const clipRect = clippingAncestorOf(anchor)?.getBoundingClientRect();
        const top = Math.max(clipRect?.top ?? 0, 0);
        const bottom = Math.min(
            clipRect?.bottom ?? window.innerHeight,
            window.innerHeight,
        );
        const spaceAbove = anchorRect.top - top;
        const spaceBelow = bottom - anchorRect.bottom;
        const opensDownward =
            list.offsetHeight > spaceAbove && spaceBelow > spaceAbove;

        list.dataset.side = opensDownward ? 'bottom' : 'top';
    }, [measureKey]);

    return listRef;
}
