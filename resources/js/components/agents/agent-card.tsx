import { Link } from '@inertiajs/react';
import { AgentPills } from '@/components/agents/agent-pills';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentData } from '@/lib/agent-kinds';
import { agentOwnerText, agentRunsOnText } from '@/lib/agent-summary';
import { formatCost } from '@/lib/format-cost';
import { cn } from '@/lib/utils';
import { show as showAgent } from '@/routes/agents';

export interface IAgentCardProps {
    agent: TAgentData;
}

/**
 * An agent on the Agents overview: its tile, name, kind, whether it works
 * right now, and what it has cost. The card opens the agent's page.
 */
export function AgentCard({ agent }: IAgentCardProps) {
    return (
        <li>
            <Link
                href={showAgent(agent.public_id)}
                className={cn(
                    'flex h-full gap-3.5 rounded-xl border bg-card p-4 transition-colors hover:bg-muted/40 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                    agent.is_working
                        ? 'border-messages-working/40'
                        : 'border-border',
                )}
            >
                <UserAvatar
                    user={agent}
                    variant="tile"
                    className={cn(
                        'size-11 shrink-0 rounded-[10px] text-base',
                        !agent.active && 'opacity-60',
                    )}
                />
                <span className="flex min-w-0 flex-1 flex-col gap-1.5">
                    <span className="truncate text-[15px] font-bold">
                        {agent.name}
                    </span>
                    <AgentPills agent={agent} />
                    <span className="truncate text-[13px] text-muted-foreground">
                        {agent.is_own
                            ? agentRunsOnText(agent)
                            : agentOwnerText(agent)}
                    </span>
                    <span className="text-[13px] text-muted-foreground">
                        {agent.total_cost_usd > 0
                            ? `About ${formatCost(agent.total_cost_usd)} so far`
                            : 'No cost yet'}
                    </span>
                </span>
            </Link>
        </li>
    );
}
