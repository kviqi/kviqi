import { ArrowDown } from 'lucide-react';

export interface IJumpToNewestButtonProps {
    /** Such as "New messages". */
    label: string;
    onClick(): void;
}

/** Floats over the bottom of a conversation when new items arrived below. */
export function JumpToNewestButton({
    label,
    onClick,
}: IJumpToNewestButtonProps) {
    return (
        <button
            type="button"
            onClick={onClick}
            className="absolute bottom-3 left-1/2 flex h-8 -translate-x-1/2 items-center gap-1.5 rounded-full bg-primary px-3.5 text-sm font-semibold text-primary-foreground shadow-md transition hover:bg-primary/90 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            {label}
            <ArrowDown className="size-4" aria-hidden />
        </button>
    );
}
