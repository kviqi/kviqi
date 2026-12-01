import { Link } from '@inertiajs/react';
import { AgentPills } from '@/components/agents/agent-pills';
import { Button } from '@/components/ui/button';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentData } from '@/lib/agent-kinds';
import { agentOwnerText, agentRunsOnText } from '@/lib/agent-summary';
import { show as showAgent } from '@/routes/agents';

export interface IAgentChatHeadingProps {
    agent: TAgentData;
    /** It works now, here or elsewhere. */
    isWorking: boolean;
}

/**
 * The top of a direct chat with an agent: its picture, its name with its
 * kind and whether it works, whose it is and where it runs, and a link to
 * its page.
 */
export function AgentChatHeading({ agent, isWorking }: IAgentChatHeadingProps) {
    return (
        <>
            <div className="flex min-w-0 flex-1 items-center gap-3">
                <UserAvatar
                    user={agent}
                    variant="tile"
                    className="size-10 shrink-0 rounded-[10px] text-xl"
                />
                <div className="min-w-0">
                    <div className="flex min-w-0 items-center gap-2">
                        <h2 className="truncate text-lg leading-tight font-bold">
                            {agent.name}
                        </h2>
                        <AgentPills
                            agent={{ ...agent, is_working: isWorking }}
                            className="hidden flex-nowrap sm:flex"
                        />
                    </div>
                    <p className="truncate text-[13px] text-muted-foreground">
                        {agentOwnerText(agent)} · {agentRunsOnText(agent)}
                        {agent.runtime_name && !agent.runtime_is_online
                            ? ' · offline'
                            : null}
                    </p>
                </div>
            </div>
            <Button
                asChild
                variant="outline"
                className="hidden min-h-11 rounded-lg sm:inline-flex md:min-h-9"
            >
                <Link href={showAgent(agent.public_id)}>Open agent</Link>
            </Button>
        </>
    );
}
