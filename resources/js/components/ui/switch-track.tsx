import { cn } from '@/lib/utils';

export interface ISwitchTrackProps {
    checked: boolean;
    className?: string;
}

/**
 * The small on/off track drawn inside a `role="switch"` button, which owns
 * the label, `aria-checked` and the click. Decorative.
 */
export function SwitchTrack({ checked, className }: ISwitchTrackProps) {
    return (
        <span
            aria-hidden
            className={cn(
                'relative h-[15px] w-[26px] shrink-0 rounded-full transition-colors',
                checked ? 'bg-primary' : 'bg-muted-foreground/35',
                className,
            )}
        >
            <span
                className={cn(
                    'absolute top-0.5 left-0.5 size-[11px] rounded-full bg-background shadow-xs dark:bg-foreground transition-transform',
                    checked && 'translate-x-[11px]',
                )}
            />
        </span>
    );
}
