import { cn } from '@/lib/utils';

/** A bordered chip in the Todos list, or a quiet line under a Home todo. */
export type TTodoChipVariant = 'chip' | 'quiet';

/** The look of the task, message or comment a todo links to. */
export function todoChipClass(variant: TTodoChipVariant): string {
    return cn(
        'inline-flex max-w-full min-w-0 items-center gap-1.5 text-[12.5px] whitespace-nowrap transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
        variant === 'chip'
            ? 'max-w-60 rounded-md border border-border px-[7px] py-px text-foreground/80 hover:bg-muted'
            : 'self-start rounded-sm text-muted-foreground hover:text-foreground hover:underline',
    );
}
