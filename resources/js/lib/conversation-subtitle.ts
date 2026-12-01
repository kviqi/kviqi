import type { TAgentData } from '@/lib/agent-kinds';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import type { TConversationData } from '@/lib/conversation-helpers';
import { plural } from '@/lib/plural';

/**
 * The line under a conversation's name. A channel: its description, whether
 * it is public, its members and its tools. A chat with others: its people and agents. Otherwise who you are talking to.
 */
export function conversationSubtitle(
    conversation: TConversationData,
    agent: TAgentData | null,
): string {
    const agentCount = conversation.participants.filter(
        (participant) => participant.is_agent,
    ).length;

    if (conversation.kind === 'channel') {
        return [
            conversation.description,
            conversation.visibility === 'private' ? 'Private' : 'Public',
            plural(conversation.participants.length + 1, 'member'),
            conversation.tool_count
                ? plural(conversation.tool_count, 'tool')
                : null,
        ]
            .filter(Boolean)
            .join(' · ');
    }

    if (conversation.kind === 'chat' && conversation.people_count > 1) {
        return [
            plural(conversation.people_count, 'person', 'people'),
            agentCount > 0 ? plural(agentCount, 'agent') : null,
        ]
            .filter(Boolean)
            .join(' · ');
    }

    const names = conversation.participants.map(
        (participant) => participant.name,
    );
    const people = ['You', ...names].join(' and ');

    return agent
        ? `${people} · ${AGENT_KIND_LABELS[agent.kind]} agent`
        : people;
}
