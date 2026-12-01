import { Check } from 'lucide-react';
import { ACCENTS, useAppearance } from '@/hooks/use-appearance';
import type { Accent } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

const ACCENT_LABELS: Record<Accent, string> = {
    neutral: 'Neutral',
    blue: 'Blue',
    green: 'Green',
    violet: 'Violet',
    rose: 'Rose',
    orange: 'Orange',
    teal: 'Teal',
    amber: 'Amber',
};

export interface IAppearanceAccentSwatchesProps {
    /** The id of the label that names the group. */
    labelledBy?: string;
}

/** The eight accents as named round swatches. Saves as you pick. */
export function AppearanceAccentSwatches({
    labelledBy,
}: IAppearanceAccentSwatchesProps) {
    const { accent, updateAccent } = useAppearance();

    return (
        <div
            role="radiogroup"
            aria-labelledby={labelledBy}
            aria-label={labelledBy ? undefined : 'Accent color'}
            className="flex flex-wrap gap-1"
        >
            {ACCENTS.map((value) => {
                const isSelected = accent === value;

                return (
                    <label
                        key={value}
                        className={cn(
                            'flex w-[54px] cursor-pointer flex-col items-center gap-1.5 text-xs text-muted-foreground',
                            isSelected && 'font-semibold text-foreground',
                        )}
                    >
                        <button
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            onClick={() => updateAccent(value)}
                            data-accent-preview={value}
                            className={cn(
                                'flex size-11 items-center justify-center rounded-full shadow-[inset_0_0_0_1px] shadow-foreground/10 transition-transform outline-none hover:scale-105 sm:size-[34px]',
                                'focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                isSelected &&
                                    'ring-2 ring-foreground ring-offset-2 ring-offset-background focus-visible:ring-2',
                            )}
                        >
                            {isSelected ? (
                                <Check
                                    className="size-4 text-primary-foreground"
                                    strokeWidth={3}
                                    aria-hidden
                                />
                            ) : null}
                        </button>
                        {ACCENT_LABELS[value]}
                    </label>
                );
            })}
        </div>
    );
}
