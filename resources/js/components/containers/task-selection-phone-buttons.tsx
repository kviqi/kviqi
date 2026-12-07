import { ChevronRight } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export interface ITaskSelectionPhoneButtonProps extends ComponentProps<'button'> {
    icon: LucideIcon;
    label: string;
    /** The icon sits on a small primary tile, for Ask agent. */
    isPrimary?: boolean;
}

/** One of the phone bar's four buttons: icon above label. */
export function TaskSelectionPhoneTile({
    icon: Icon,
    label,
    isPrimary = false,
    className,
    ...props
}: ITaskSelectionPhoneButtonProps) {
    return (
        <button
            type="button"
            className={cn(
                'flex min-h-14 flex-1 flex-col items-center justify-center gap-1 rounded-lg text-[11.5px] font-medium text-sidebar-foreground outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring disabled:pointer-events-none disabled:opacity-50 data-[state=open]:bg-sidebar-primary data-[state=open]:text-sidebar-primary-foreground',
                className,
            )}
            {...props}
        >
            <span
                className={cn(
                    'flex size-6 items-center justify-center rounded-md',
                    isPrimary && 'bg-primary text-primary-foreground',
                )}
            >
                <Icon aria-hidden className="size-[18px]" />
            </span>
            {label}
        </button>
    );
}

/** A row in the phone's "N tasks" sheet. */
export function TaskSelectionSheetRow({
    icon: Icon,
    label,
    isPrimary = false,
    className,
    ...props
}: ITaskSelectionPhoneButtonProps) {
    return (
        <button
            type="button"
            className={cn(
                'flex min-h-12 w-full items-center gap-3 rounded-lg px-3 text-left text-[15px] text-foreground outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring data-[state=open]:bg-muted',
                className,
            )}
            {...props}
        >
            <span
                className={cn(
                    'flex size-7 items-center justify-center rounded-md text-muted-foreground',
                    isPrimary && 'bg-primary text-primary-foreground',
                )}
            >
                <Icon aria-hidden className="size-[18px]" />
            </span>
            <span className="flex-1">{label}</span>
            <ChevronRight
                aria-hidden
                className="size-4 text-muted-foreground"
            />
        </button>
    );
}
