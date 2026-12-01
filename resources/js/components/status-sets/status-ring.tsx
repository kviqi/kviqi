import type { CSSProperties } from 'react';
import type { TStatusType } from '@/components/status-sets/types';
import { cn } from '@/lib/utils';

export interface IStatusRingProps {
    type: TStatusType;
    /** The status's own color; gray when it has none. */
    color: string | null;
    className?: string;
}

/**
 * A task's status as a small ring: dashed when it has not started, half full
 * while it is in motion, a filled check when done, and a crossed ring when
 * closed. Decorative; the status name is always shown or labelled beside it.
 */
export function StatusRing({ type, color, className }: IStatusRingProps) {
    return (
        <svg
            viewBox="0 0 20 20"
            aria-hidden
            className={cn(
                'size-[18px] shrink-0 text-(--status)',
                type === 'closed' && 'text-muted-foreground',
                className,
            )}
            style={
                {
                    '--status': color ?? 'var(--muted-foreground)',
                } as CSSProperties
            }
        >
            {type === 'open' ? (
                <circle
                    cx="10"
                    cy="10"
                    r="8"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeDasharray="3 2.3"
                />
            ) : null}
            {type === 'active' ? (
                <>
                    <circle
                        cx="10"
                        cy="10"
                        r="8"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                    />
                    <path d="M10 4a6 6 0 0 1 0 12z" fill="currentColor" />
                </>
            ) : null}
            {type === 'done' ? (
                <>
                    <circle cx="10" cy="10" r="9" fill="currentColor" />
                    <path
                        d="M6 10.5l2.6 2.5L14 7.5"
                        fill="none"
                        className="stroke-background"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                </>
            ) : null}
            {type === 'closed' ? (
                <>
                    <circle
                        cx="10"
                        cy="10"
                        r="8"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                    />
                    <path
                        d="M7 13l6-6"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                    />
                </>
            ) : null}
        </svg>
    );
}
