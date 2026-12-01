import { SidebarPanelLink } from '@/components/sidebar/sidebar-panel-link';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentData } from '@/lib/agent-kinds';
import { cn } from '@/lib/utils';
import { show as showAgent } from '@/routes/agents';

export interface IAgentsPanelItemProps {
    agent: TAgentData;
    isActive: boolean;
    /** What follows the name: the agent's kind, or its owner's name. */
    detail: string;
}

/**
 * One agent in the Agents panel: its emoji tile, a teal dot while it works,
 * and its kind. Inactive agents are dimmed and say so.
 */
export function AgentsPanelItem({
    agent,
    isActive,
    detail,
}: IAgentsPanelItemProps) {
    return (
        <li className={cn(!agent.active && !isActive && 'opacity-55')}>
            <SidebarPanelLink
                href={showAgent(agent.public_id)}
                isActive={isActive}
                leading={
                    <UserAvatar
                        user={agent}
                        variant="tile"
                        className="size-6 rounded-md text-[11px]"
                    />
                }
                trailing={
                    <>
                        {agent.is_working ? (
                            <span
                                className="size-2 shrink-0 rounded-full bg-messages-working ring-2 ring-sidebar-strong/85"
                                aria-hidden
                            />
                        ) : null}
                        <span
                            className={cn(
                                'shrink-0 text-xs font-normal',
                                isActive
                                    ? 'text-sidebar-primary-foreground/80'
                                    : 'text-sidebar-muted',
                            )}
                        >
                            {agent.active ? detail : 'Inactive'}
                        </span>
                    </>
                }
            >
                {agent.name}
                {agent.is_working ? (
                    <span className="sr-only">, working</span>
                ) : null}
            </SidebarPanelLink>
        </li>
    );
}
