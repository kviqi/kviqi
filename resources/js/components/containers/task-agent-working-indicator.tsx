import { WORKING_STRONG_TEXT_CLASS } from '@/lib/agent-run-status';
import { cn } from '@/lib/utils';

export interface ITaskAgentWorkingIndicatorProps {
    /** The working agent's name; "Agent" when it is not known. */
    agentName?: string | null;
    /** What it says instead of "Scout is working", such as "Working". */
    label?: string;
    /** `pill` sits beside a title in the list; `inline` is a line on a board card. */
    variant?: 'pill' | 'inline';
    className?: string;
}

/** "Scout is working", in teal, while an agent works on a task. */
export function TaskAgentWorkingIndicator({
    agentName,
    label = `${agentName ?? 'Agent'} is working`,
    variant = 'pill',
    className,
}: ITaskAgentWorkingIndicatorProps) {
    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1.5 font-semibold whitespace-nowrap',
                WORKING_STRONG_TEXT_CLASS,
                variant === 'pill'
                    ? 'h-[22px] rounded-full bg-messages-working/12 px-2 text-xs'
                    : 'text-[12.5px]',
                className,
            )}
        >
            <span
                aria-hidden
                className={cn(
                    'size-1.5 shrink-0 animate-pulse rounded-full bg-messages-working',
                    variant === 'inline' &&
                        'size-[7px] ring-[3px] ring-messages-working/20',
                )}
            />
            <span className="truncate">{label}</span>
        </span>
    );
}
