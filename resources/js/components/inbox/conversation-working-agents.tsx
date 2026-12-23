import { AgentWorkingRow } from '@/components/inbox/agent-working-row';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IConversationWorkingAgentsProps {
    conversation: TConversationData;
    /** The simpler look for a narrow panel. */
    isCompact?: boolean;
}

/** A working row for each agent answering in the conversation right now. */
export function ConversationWorkingAgents({
    conversation,
    isCompact = false,
}: IConversationWorkingAgentsProps) {
    return conversation.working_agents.map((working) => {
        const participant = conversation.participants.find(
            (candidate) =>
                candidate.agent_public_id === working.agent_public_id,
        );

        return (
            <AgentWorkingRow
                key={working.agent_public_id}
                agent={{
                    name: participant?.name ?? 'An agent',
                    avatar_emoji: participant?.avatar_emoji ?? null,
                }}
                isCompact={isCompact}
                isWaiting={working.is_waiting}
                runPublicId={working.run_public_id}
            />
        );
    });
}
