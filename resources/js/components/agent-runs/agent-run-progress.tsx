import { cn } from '@/lib/utils';

export interface IAgentRunProgressBarProps {
    /** 0 to 100, or null when the agent has not said how far it is. */
    percent: number | null;
    /** What it measures, for screen readers; "Run progress" by default. */
    label?: string;
    className?: string;
}

/** A thin teal bar; it pulses while the progress is unknown. */
export function AgentRunProgressBar({
    percent,
    label = 'Run progress',
    className,
}: IAgentRunProgressBarProps) {
    const clamped =
        percent === null ? null : Math.min(100, Math.max(0, percent));

    return (
        <span
            role="progressbar"
            aria-label={label}
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={clamped ?? undefined}
            aria-valuetext={
                clamped === null ? 'Working' : `${clamped} percent done`
            }
            className={cn(
                'relative block h-[5px] w-20 shrink-0 overflow-hidden rounded-full bg-messages-working/20',
                className,
            )}
        >
            {clamped === null ? (
                <span className="block h-full w-full rounded-full bg-messages-working/70 motion-safe:animate-pulse" />
            ) : (
                <span
                    className="block h-full rounded-full bg-messages-working transition-[width] duration-300"
                    style={{ width: `${clamped}%` }}
                />
            )}
        </span>
    );
}

/** Three teal dots that bounce while an agent works. Decorative. */
export function AgentWorkingDots() {
    return (
        <span className="flex shrink-0 gap-1" aria-hidden>
            <span className="size-1.5 rounded-full bg-messages-working motion-safe:animate-bounce motion-safe:[animation-delay:-0.3s]" />
            <span className="size-1.5 rounded-full bg-messages-working/60 motion-safe:animate-bounce motion-safe:[animation-delay:-0.15s]" />
            <span className="size-1.5 rounded-full bg-messages-working/30 motion-safe:animate-bounce" />
        </span>
    );
}
