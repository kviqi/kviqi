import { cn } from '@/lib/utils';

export interface IAgentTagProps {
    /** `list` is outlined, for the dark conversation list. */
    variant?: 'default' | 'list';
    /** "Agent" by default; "Anna's agent" in a group, or "Tool". */
    label?: string;
    className?: string;
}

/**
 * Marks a name in Messages as an agent (or a connected tool) rather than a
 * person.
 */
export function AgentTag({
    variant = 'default',
    label = 'Agent',
    className,
}: IAgentTagProps) {
    return (
        <span
            className={cn(
                'inline-flex h-[18px] shrink-0 items-center rounded px-1.5 text-[11px] leading-none font-semibold',
                variant === 'list'
                    ? 'border border-sidebar-border text-sidebar-foreground'
                    : 'bg-muted text-muted-foreground',
                className,
            )}
        >
            {label}
        </span>
    );
}
