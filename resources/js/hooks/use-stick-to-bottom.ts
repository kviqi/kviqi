import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import type { RefObject } from 'react';

/** How close (in pixels) to the bottom still counts as reading the newest. */
const NEAR_BOTTOM_PX = 100;

export interface IStickToBottomOptions {
    /** The newest message, to notice when another arrives. */
    newestKey: string | null;
    /** Whether the newest message is the viewer's own. */
    newestIsMine: boolean;
    /** Opens at the bottom; false when a link scrolls to an older message. */
    startsAtBottom: boolean;
}

export interface IStickToBottom {
    scrollRef: RefObject<HTMLDivElement | null>;
    contentRef: RefObject<HTMLDivElement | null>;
    onScroll(): void;
    /** A message arrived while the viewer was reading further up. */
    hasNewBelow: boolean;
    jumpToBottom(): void;
}

/**
 * Keeps a chat scrolled to its newest message, like Slack: it opens at the
 * bottom before the first paint, and stays there as messages arrive or the
 * list grows, while the viewer is near the bottom. Reading further up is left
 * alone, and `hasNewBelow` tells when something new came in. Your own new
 * message always brings you down. Mount it once per conversation.
 */
export function useStickToBottom({
    newestKey,
    newestIsMine,
    startsAtBottom,
}: IStickToBottomOptions): IStickToBottom {
    const scrollRef = useRef<HTMLDivElement>(null);
    const contentRef = useRef<HTMLDivElement>(null);
    const isPinnedRef = useRef(startsAtBottom);
    const previousNewestRef = useRef(newestKey);
    const [isPinned, setIsPinned] = useState(startsAtBottom);
    const [seenNewestKey, setSeenNewestKey] = useState(newestKey);

    const scrollToBottom = (): void => {
        const scrollArea = scrollRef.current;

        if (scrollArea !== null) {
            scrollArea.scrollTop = scrollArea.scrollHeight;
        }
    };

    useLayoutEffect(() => {
        const isNew = previousNewestRef.current !== newestKey;
        previousNewestRef.current = newestKey;

        if (isPinnedRef.current || (isNew && newestIsMine)) {
            isPinnedRef.current = true;
            scrollToBottom();
        }
    }, [newestKey, newestIsMine]);

    // The list grows after it shows (fonts, pictures, reactions) and the
    // page's height can settle late; stay at the bottom through both.
    useEffect(() => {
        const scrollArea = scrollRef.current;
        const content = contentRef.current;

        if (scrollArea === null || content === null) {
            return;
        }

        const observer = new ResizeObserver(() => {
            if (isPinnedRef.current) {
                scrollToBottom();
            }
        });
        observer.observe(scrollArea);
        observer.observe(content);

        return () => observer.disconnect();
    }, []);

    const onScroll = (): void => {
        const scrollArea = scrollRef.current;

        if (scrollArea === null) {
            return;
        }

        const distance =
            scrollArea.scrollHeight -
            scrollArea.scrollTop -
            scrollArea.clientHeight;
        const isNearBottom = distance < NEAR_BOTTOM_PX;
        isPinnedRef.current = isNearBottom;
        setIsPinned(isNearBottom);

        if (isNearBottom) {
            setSeenNewestKey(newestKey);
        }
    };

    return {
        scrollRef,
        contentRef,
        onScroll,
        hasNewBelow: !isPinned && !newestIsMine && newestKey !== seenNewestKey,
        jumpToBottom: () => {
            isPinnedRef.current = true;
            scrollToBottom();
        },
    };
}
