import { MessageSquare, Pencil } from 'lucide-react';
import { AgentMoreMenu } from '@/components/agents/agent-more-menu';
import { AgentPills } from '@/components/agents/agent-pills';
import { Button } from '@/components/ui/button';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentData } from '@/lib/agent-kinds';
import { agentOwnerText, agentRunsOnText } from '@/lib/agent-summary';

export interface IAgentPageHeaderProps {
    agent: TAgentData;
    /** Set when you can chat with the agent. */
    onChat?(): void;
    /** Set when you can change the agent. */
    onEdit?(): void;
    /** Set when you can remove the agent. */
    onDelete?(): void;
}

/**
 * The top of an agent's page: its big emoji tile, name, kind and state,
 * where it runs, and what you can do with it.
 */
export function AgentPageHeader({
    agent,
    onChat,
    onEdit,
    onDelete,
}: IAgentPageHeaderProps) {
    return (
        <header className="flex flex-wrap items-center gap-x-4.5 gap-y-3">
            <UserAvatar
                user={agent}
                variant="tile"
                className="size-16 shrink-0 rounded-[14px] text-2xl"
            />
            <div className="min-w-0 flex-1 basis-56">
                <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                    <h1 className="truncate text-2xl font-bold">
                        {agent.name}
                    </h1>
                    <AgentPills agent={agent} />
                </div>
                <p className="mt-1 text-sm text-muted-foreground">
                    {agentOwnerText(agent)} · {agentRunsOnText(agent)}
                </p>
            </div>
            <div className="flex items-center gap-2">
                {onChat ? (
                    <Button
                        type="button"
                        onClick={onChat}
                        className="h-11 md:h-9"
                    >
                        <MessageSquare aria-hidden />
                        Chat with {agent.name}
                    </Button>
                ) : null}
                {onEdit ? (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onEdit}
                        className="h-11 md:h-9"
                    >
                        <Pencil aria-hidden />
                        Edit
                    </Button>
                ) : null}
                {onDelete ? (
                    <AgentMoreMenu agentName={agent.name} onDelete={onDelete} />
                ) : null}
            </div>
        </header>
    );
}
