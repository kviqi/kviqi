import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export interface IForYouIconButtonProps extends ComponentProps<'button'> {
    icon: LucideIcon;
    label: string;
    /** Drawn with a border, for the one action a row is for. */
    isOutlined?: boolean;
}

/** A small square icon button in a For you row, named for screen readers. */
export function ForYouIconButton({
    icon: Icon,
    label,
    isOutlined = false,
    className,
    ...props
}: IForYouIconButtonProps) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            className={cn(
                'inline-flex size-11 shrink-0 items-center justify-center rounded-[7px] text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 md:size-7',
                isOutlined &&
                    'border bg-background hover:border-messages-done hover:bg-messages-done-surface hover:text-messages-done',
                className,
            )}
            {...props}
        >
            <Icon className="size-[15px]" strokeWidth={2} aria-hidden />
        </button>
    );
}
