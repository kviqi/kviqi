import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface ITodoCheckButtonProps {
    title: string;
    isCompleted: boolean;
    isBusy?: boolean;
    onToggle(): void;
}

/**
 * A todo's round checkbox: empty while open, filled with a check when done.
 * Clicking completes or reopens it. The hit area is 44px on phones.
 */
export function TodoCheckButton({
    title,
    isCompleted,
    isBusy = false,
    onToggle,
}: ITodoCheckButtonProps) {
    return (
        <button
            type="button"
            role="checkbox"
            aria-checked={isCompleted}
            aria-label={isCompleted ? `Reopen ${title}` : `Complete ${title}`}
            disabled={isBusy}
            onClick={(event) => {
                event.stopPropagation();
                onToggle();
            }}
            className="group/check -m-3 flex size-11 shrink-0 items-center justify-center rounded-full focus-visible:outline-none disabled:opacity-50 md:-m-1 md:size-[26px]"
        >
            <span
                aria-hidden
                className={cn(
                    'flex size-[18px] items-center justify-center rounded-full border-[1.5px] transition-colors group-focus-visible/check:ring-[3px] group-focus-visible/check:ring-ring/50',
                    isCompleted
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-muted-foreground/50 bg-background group-hover/check:border-primary',
                )}
            >
                {isCompleted ? (
                    <Check className="size-3" strokeWidth={3} />
                ) : null}
            </span>
        </button>
    );
}
