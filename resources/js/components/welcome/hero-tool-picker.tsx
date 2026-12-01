import { AGENT_TOOLS } from '@/components/welcome/constants';
import { cn } from '@/lib/utils';

export interface IHeroToolPickerProps {
    activeIndex: number;
    onPick: (index: number) => void;
    className?: string;
}

/** The AI tools kviqi runs, as chips; the one in the headline is filled in. */
export function HeroToolPicker({
    activeIndex,
    onPick,
    className,
}: IHeroToolPickerProps) {
    return (
        <ul
            aria-label="AI tools kviqi can run"
            className={cn('flex flex-wrap gap-2', className)}
        >
            {AGENT_TOOLS.map((tool, index) => {
                const isActive = index === activeIndex;

                return (
                    <li key={tool}>
                        <button
                            type="button"
                            aria-pressed={isActive}
                            onClick={() => onPick(index)}
                            className={cn(
                                'rounded-full border px-3 py-1.5 text-[13px] font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                isActive
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-card text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {tool}
                        </button>
                    </li>
                );
            })}
        </ul>
    );
}
