import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export interface ITaskSelectionBarButtonProps extends ComponentProps<'button'> {
    icon: LucideIcon;
    label: string;
    /**
     * Only the icon shows. Otherwise the label shows too when the bar (an
     * `@container`) is wide enough.
     */
    iconOnly?: boolean;
}

/**
 * An icon and label on the dark selection bar. The one whose menu is open
 * sits on the sidebar's active tile.
 */
export function TaskSelectionBarButton({
    icon: Icon,
    label,
    iconOnly = false,
    className,
    ...props
}: ITaskSelectionBarButtonProps) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            className={cn(
                'inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg px-2.5 text-[13.5px] font-medium text-sidebar-foreground transition-colors outline-none',
                'hover:bg-sidebar-hover hover:text-sidebar-strong focus-visible:ring-2 focus-visible:ring-sidebar-ring disabled:pointer-events-none disabled:opacity-50',
                'data-[state=open]:bg-sidebar-primary data-[state=open]:text-sidebar-primary-foreground',
                iconOnly && 'w-9 justify-center px-0',
                className,
            )}
            {...props}
        >
            <Icon aria-hidden className="size-4" />
            {iconOnly ? null : (
                <span aria-hidden className="hidden @[56rem]:inline">
                    {label}
                </span>
            )}
        </button>
    );
}

/** A thin line between groups of buttons on the selection bar. */
export function TaskSelectionBarDivider() {
    return (
        <span
            aria-hidden
            className="mx-1 h-6 w-px shrink-0 bg-sidebar-border"
        />
    );
}
