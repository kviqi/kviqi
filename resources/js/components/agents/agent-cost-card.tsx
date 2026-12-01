import { COST_EXPLANATION } from '@/components/agents/cost-note';
import { PageCard } from '@/components/page-card';
import { formatCost } from '@/lib/format-cost';

export interface IAgentCostCardProps {
    totalCostUsd: number;
}

/** "Cost so far": what the agent's runs add up to, and what that means. */
export function AgentCostCard({ totalCostUsd }: IAgentCostCardProps) {
    return (
        <PageCard title="Cost so far">
            <p className="mt-2 text-[26px] leading-tight font-bold">
                {totalCostUsd > 0
                    ? `about ${formatCost(totalCostUsd)}`
                    : '$0.00'}
            </p>
            <p className="mt-1 text-[12.5px] leading-normal text-muted-foreground">
                {COST_EXPLANATION}
            </p>
        </PageCard>
    );
}
