import type { CSSProperties } from 'react';

export interface IContainerSprintProgressProps {
    done: number;
    total: number;
    /** Done tasks are only loaded with "Show done"; without them only what is left is known. */
    includeDone: boolean;
}

/** "31 of 50 pts" with a small bar, or "19 pts left" while done tasks are hidden. */
export function ContainerSprintProgress({
    done,
    total,
    includeDone,
}: IContainerSprintProgressProps) {
    if (total === 0) {
        return null;
    }

    if (!includeDone) {
        return (
            <span className="text-[12.5px] whitespace-nowrap text-muted-foreground">
                {total} pts left
            </span>
        );
    }

    const percent = Math.round((done / total) * 100);

    return (
        <span className="flex items-center gap-2">
            <span
                role="progressbar"
                aria-label="Sprint points done"
                aria-valuemin={0}
                aria-valuemax={total}
                aria-valuenow={done}
                className="h-1.5 w-28 overflow-hidden rounded-full bg-muted sm:w-40"
            >
                <span
                    className="block h-full w-(--progress) rounded-full bg-primary"
                    style={{ '--progress': `${percent}%` } as CSSProperties}
                />
            </span>
            <span className="text-[12.5px] whitespace-nowrap text-muted-foreground">
                {done} of {total} pts
            </span>
        </span>
    );
}
