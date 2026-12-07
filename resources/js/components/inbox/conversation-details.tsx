import { AgentAvatarMenu } from '@/components/agents/agent-avatar-menu';
import { AgentChatsSection } from '@/components/inbox/agent-chats-section';
import { AgentMemorySection } from '@/components/inbox/agent-memory-section';
import { AgentRecentRunsSection } from '@/components/inbox/agent-recent-runs-section';
import { AgentTag } from '@/components/inbox/agent-tag';
import { ConversationTasksSection } from '@/components/inbox/conversation-tasks-section';
import { GroupConversationDetails } from '@/components/inbox/group-conversation-details';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentData } from '@/lib/agent-kinds';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import { agentToolLabel } from '@/lib/agent-tools';
import {
    conversationAgent,
    isGroupConversation,
} from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IConversationDetailsProps {
    conversation: TConversationData;
    /** The agent in this conversation, when it is one of yours. */
    agent: TAgentData | null;
}

interface IAgentDescriptionProps {
    agent: TAgentData | null;
    isYours: boolean;
}

/** What kind of agent it is, whose, and where it runs. */
function AgentDescription({ agent, isYours }: IAgentDescriptionProps) {
    if (agent === null) {
        return (
            <p className="text-xs text-muted-foreground">
                {isYours ? 'Your agent' : 'Agent'}
            </p>
        );
    }

    return (
        <>
            <p className="text-xs text-muted-foreground">
                {AGENT_KIND_LABELS[agent.kind]} · Your agent
            </p>
            {agent.runtime_name && agent.tool ? (
                <p className="text-xs text-muted-foreground">
                    Runs on {agent.runtime_name} · {agentToolLabel(agent.tool)}
                </p>
            ) : null}
        </>
    );
}

/**
 * Who is in a direct conversation, an agent's recent runs and your chats with
 * it, the tasks made from it, and what the agent remembers. Chats and channels show their own details.
 */
export function ConversationDetails({
    conversation,
    agent,
}: IConversationDetailsProps) {
    if (isGroupConversation(conversation)) {
        return <GroupConversationDetails conversation={conversation} />;
    }

    const agentPublicId = conversationAgent(conversation)?.agent_public_id;

    return (
        <div className="space-y-6 text-sm">
            <section className="space-y-3">
                <h3 className="text-[13px] font-semibold text-foreground/80">
                    With
                </h3>
                <ul className="space-y-3">
                    {conversation.participants.map((participant) => (
                        <li
                            key={participant.email}
                            className="flex items-center gap-3"
                        >
                            {agent?.is_own &&
                            participant.agent_public_id === agent.public_id ? (
                                <AgentAvatarMenu
                                    agentPublicId={agent.public_id}
                                    name={participant.name}
                                    emoji={participant.avatar_emoji}
                                    variant="tile"
                                    className="size-12 rounded-[10px] text-sm"
                                />
                            ) : (
                                <UserAvatar
                                    user={participant}
                                    variant="tile"
                                    className="size-12 rounded-[10px] text-sm"
                                />
                            )}
                            <div className="min-w-0">
                                <p className="flex items-center gap-1.5 font-bold">
                                    <span className="truncate">
                                        {participant.name}
                                    </span>
                                    {participant.is_agent ? <AgentTag /> : null}
                                </p>
                                {participant.is_agent ? (
                                    <AgentDescription
                                        agent={agent}
                                        isYours={
                                            conversation.replies_start_agent
                                        }
                                    />
                                ) : null}
                            </div>
                        </li>
                    ))}
                </ul>
            </section>

            {agentPublicId ? (
                <>
                    <AgentRecentRunsSection agentPublicId={agentPublicId} />
                    <AgentChatsSection />
                </>
            ) : null}

            <ConversationTasksSection place="conversation" />

            {conversation.replies_start_agent ? (
                <AgentMemorySection
                    title="What it remembers"
                    place="conversation"
                />
            ) : null}
        </div>
    );
}
