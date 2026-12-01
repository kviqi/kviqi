import { TaskAgentWorkingIndicator } from '@/components/containers/task-agent-working-indicator';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import type { TAgentData } from '@/lib/agent-kinds';
import { cn } from '@/lib/utils';

const PILL_CLASS =
    'inline-flex h-[22px] shrink-0 items-center gap-1.5 rounded-full px-2 text-xs font-semibold whitespace-nowrap';

export interface IAgentPillsProps {
    agent: Pick<TAgentData, 'kind' | 'active' | 'is_working'>;
    className?: string;
}

/**
 * An agent's kind, then whether it is working (in teal) or switched off.
 * Each says so in words, never by color alone.
 */
export function AgentPills({ agent, className }: IAgentPillsProps) {
    return (
        <span className={cn('flex flex-wrap items-center gap-2', className)}>
            <span className={cn(PILL_CLASS, 'bg-muted text-foreground/80')}>
                {AGENT_KIND_LABELS[agent.kind]}
            </span>
            {agent.is_working ? (
                <TaskAgentWorkingIndicator label="Working" />
            ) : null}
            {agent.active ? null : (
                <span
                    className={cn(
                        PILL_CLASS,
                        'border border-border text-muted-foreground',
                    )}
                >
                    Inactive
                </span>
            )}
        </span>
    );
}
