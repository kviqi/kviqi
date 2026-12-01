import { usePage } from '@inertiajs/react';
import { Plus, Sparkles } from 'lucide-react';
import { AgentsPanelItem } from '@/components/sidebar/agents-panel-item';
import { SidebarPanelAction } from '@/components/sidebar/sidebar-panel-action';
import { SidebarPanelGroup } from '@/components/sidebar/sidebar-panel-group';
import { SidebarPanelHeader } from '@/components/sidebar/sidebar-panel-header';
import { SidebarPanelLink } from '@/components/sidebar/sidebar-panel-link';
import { NEW_AGENT, showAgentDialog } from '@/hooks/use-agent-form-dialog';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { TAgentData } from '@/lib/agent-kinds';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import { agentListRank } from '@/lib/agent-summary';
import { show as showAgent } from '@/routes/agents';
import { index as skillsIndex } from '@/routes/skills';

type TAgentsPageProps = {
    agents?: TAgentData[];
    runtimes?: unknown[];
};

/**
 * Agents: a "+" to create one, then your agents with their picture, kind,
 * and a teal dot while they work. Each opens its own page.
 */
export function AgentsPanel() {
    const { agents = [], runtimes = [] } = usePage<TAgentsPageProps>().props;
    const { currentUrl, isCurrentUrl } = useCurrentUrl();
    const ownAgents = agents.filter((listed) => agentListRank(listed) === 0);
    const sharedAgents = agents.filter((listed) => agentListRank(listed) === 1);
    const otherAgents = agents.filter((listed) => agentListRank(listed) === 2);
    const canCreate = runtimes.length > 0;

    return (
        <>
            <SidebarPanelHeader
                title="Agents"
                action={
                    <SidebarPanelAction
                        label={
                            canCreate
                                ? 'Create agent'
                                : 'Connect a computer to create an agent'
                        }
                        icon={Plus}
                        disabled={!canCreate}
                        onClick={() => showAgentDialog(NEW_AGENT, currentUrl)}
                    />
                }
            />
            <nav
                aria-label="Agents"
                className="min-h-0 flex-1 space-y-3 overflow-y-auto px-2.5 pt-1 pb-4"
            >
                <SidebarPanelLink
                    href={skillsIndex()}
                    isActive={isCurrentUrl(skillsIndex())}
                    icon={Sparkles}
                >
                    Skills
                </SidebarPanelLink>
                <SidebarPanelGroup
                    title="Your agents"
                    emptyText={
                        ownAgents.length > 0
                            ? null
                            : canCreate
                              ? 'No agents yet. Make one with the + button.'
                              : 'Connect this computer first, then make an agent.'
                    }
                >
                    {ownAgents.map((ownAgent) => (
                        <AgentsPanelItem
                            key={ownAgent.public_id}
                            agent={ownAgent}
                            isActive={isCurrentUrl(
                                showAgent(ownAgent.public_id),
                            )}
                            detail={AGENT_KIND_LABELS[ownAgent.kind]}
                        />
                    ))}
                </SidebarPanelGroup>
                {sharedAgents.length > 0 ? (
                    <SidebarPanelGroup title="Shared">
                        {sharedAgents.map((sharedAgent) => (
                            <AgentsPanelItem
                                key={sharedAgent.public_id}
                                agent={sharedAgent}
                                isActive={isCurrentUrl(
                                    showAgent(sharedAgent.public_id),
                                )}
                                detail={AGENT_KIND_LABELS[sharedAgent.kind]}
                            />
                        ))}
                    </SidebarPanelGroup>
                ) : null}
                {otherAgents.length > 0 ? (
                    <SidebarPanelGroup title="Other people's">
                        {otherAgents.map((otherAgent) => (
                            <AgentsPanelItem
                                key={otherAgent.public_id}
                                agent={otherAgent}
                                isActive={isCurrentUrl(
                                    showAgent(otherAgent.public_id),
                                )}
                                detail={otherAgent.owner_name ?? 'No owner'}
                            />
                        ))}
                    </SidebarPanelGroup>
                ) : null}
            </nav>
        </>
    );
}
