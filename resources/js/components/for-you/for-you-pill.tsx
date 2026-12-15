import type { IForYouPill, TForYouPillTone } from '@/lib/for-you';
import { cn } from '@/lib/utils';

const TONE_CLASSES: Record<TForYouPillTone, string> = {
    danger: 'bg-destructive/10 text-destructive',
    success: 'bg-messages-done-surface text-messages-done',
    warning: 'bg-warning/20 text-foreground',
    info: 'bg-primary/10 text-primary',
};

export interface IForYouPillProps {
    pill: IForYouPill;
    className?: string;
}

/** A result in words on a soft tint, such as "Approved". */
export function ForYouPill({ pill, className }: IForYouPillProps) {
    return (
        <span
            className={cn(
                'shrink-0 rounded-full px-2 py-0.5 text-[11.5px] font-semibold whitespace-nowrap',
                TONE_CLASSES[pill.tone],
                className,
            )}
        >
            {pill.label}
        </span>
    );
}
