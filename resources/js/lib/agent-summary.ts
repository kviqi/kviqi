import { agentToolLabel } from '@/lib/agent-tools';

type TAgentData = App.Actions.Agent.Data.AgentData;

/** "Runs on Mia's laptop with Claude Code", or that no machine is picked. */
export function agentRunsOnText(
    agent: Pick<TAgentData, 'runtime_name' | 'tool'>,
): string {
    if (agent.runtime_name === null || agent.tool === null) {
        return 'No machine picked';
    }

    return `Runs on ${agent.runtime_name} with ${agentToolLabel(agent.tool)}`;
}

/** "Your agent", "Shared with everyone", or whose agent it is. */
export function agentOwnerText(
    agent: Pick<TAgentData, 'is_own' | 'is_shared' | 'owner_name'>,
): string {
    if (agent.is_own) {
        return 'Your agent';
    }

    if (agent.is_shared) {
        return 'Shared with everyone';
    }

    return agent.owner_name ? `${agent.owner_name}'s agent` : 'No owner';
}

/** Lists your own agents first, then shared ones, then other people's. */
export function agentListRank(
    agent: Pick<TAgentData, 'is_own' | 'is_shared'>,
): number {
    if (agent.is_own) {
        return 0;
    }

    return agent.is_shared ? 1 : 2;
}
