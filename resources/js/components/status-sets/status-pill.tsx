import type { CSSProperties, ReactNode } from 'react';
import type { TStatusType } from '@/components/status-sets/types';
import { cn } from '@/lib/utils';

export interface IStatusPillProps {
    name: string;
    /** The status's own color; gray when it has none. */
    color: string | null;
    /** Shown before the name instead of the color dot, such as a status ring. */
    icon?: ReactNode;
    /** The status's type; closed statuses are struck through. */
    type?: TStatusType;
    /** Strikes the name through whatever the type. */
    isStruck?: boolean;
    className?: string;
}

/**
 * A status name on a soft tint of its own color, with a dot (or `icon`), so
 * it never relies on color alone. The tint and text mix with the theme, so
 * any status color reads in light and dark mode.
 */
export function StatusPill({
    name,
    color,
    icon,
    type,
    isStruck = type === 'closed',
    className,
}: IStatusPillProps) {
    return (
        <span
            className={cn(
                'inline-flex h-6 max-w-full items-center gap-1.5 rounded-md px-2 text-[12.5px] font-bold tracking-[0.02em] whitespace-nowrap',
                'bg-[color-mix(in_oklab,var(--status)_14%,transparent)] text-[color-mix(in_oklab,var(--status)_62%,var(--foreground))]',
                className,
            )}
            style={
                {
                    '--status': color ?? 'var(--muted-foreground)',
                } as CSSProperties
            }
        >
            {icon ?? (
                <span
                    aria-hidden
                    className="size-2 shrink-0 rounded-full bg-(--status)"
                />
            )}
            <span className={cn('truncate', isStruck && 'line-through')}>
                {name}
            </span>
        </span>
    );
}
