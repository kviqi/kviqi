import { useEffect, useState } from 'react';
import { useMediaQuery } from '@/hooks/use-mobile';

export interface IRotatingIndex {
    index: number;
    /** Jump to one item and stop rotating, as when someone picks it. */
    pick: (index: number) => void;
}

/**
 * Steps through `count` items, one every `intervalMs`, starting over at the
 * end. It stops for good once something is picked, and never moves for people
 * who ask for reduced motion, or while rendering on the server.
 */
export function useRotatingIndex(
    count: number,
    intervalMs: number,
): IRotatingIndex {
    const [index, setIndex] = useState(0);
    const [isPicked, setIsPicked] = useState(false);
    const prefersReducedMotion = useMediaQuery(
        '(prefers-reduced-motion: reduce)',
        true,
    );

    useEffect(() => {
        if (isPicked || prefersReducedMotion || count < 2) {
            return;
        }

        const timer = window.setInterval(() => {
            setIndex((current) => (current + 1) % count);
        }, intervalMs);

        return () => window.clearInterval(timer);
    }, [count, intervalMs, isPicked, prefersReducedMotion]);

    return {
        index,
        pick: (picked) => {
            setIndex(picked);
            setIsPicked(true);
        },
    };
}
