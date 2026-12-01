import { ChevronDown, ChevronUp } from 'lucide-react';

export interface IRoutineExpandButtonProps {
    isExpanded: boolean;
    onToggle(): void;
    /** What it shows, such as "Show the whole answer". */
    showLabel: string;
    hideLabel?: string;
}

/** A quiet "Show …" / "Show less" toggle under text that is cut short or hidden. */
export function RoutineExpandButton({
    isExpanded,
    onToggle,
    showLabel,
    hideLabel = 'Show less',
}: IRoutineExpandButtonProps) {
    return (
        <button
            type="button"
            onClick={onToggle}
            aria-expanded={isExpanded}
            className="mt-1 flex min-h-11 items-center gap-1.5 rounded-[7px] text-[13px] text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-7"
        >
            {isExpanded ? (
                <ChevronUp className="size-3" aria-hidden />
            ) : (
                <ChevronDown className="size-3" aria-hidden />
            )}
            {isExpanded ? hideLabel : showLabel}
        </button>
    );
}
