import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import {
    conversationAgent,
    isPendingApproval,
    participantOwnerLabel,
} from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TParticipantData,
} from '@/lib/conversation-helpers';

export type TChatAgentData = App.Actions.Conversation.Data.ChatAgentData;

/** How an agent's line in the Chat sidebar reads: plain, busy, or waiting on you. */
export type TChatAgentTone = 'default' | 'working' | 'needs-you';

export interface IChatAgentStatus {
    text: string;
    tone: TChatAgentTone;
    /** It can't answer now: its computer is offline. */
    isOff: boolean;
}

/** Whether the agent works now: on a task anywhere, or answering in this chat. */
export function isChatAgentWorking(
    chatAgent: TChatAgentData,
    conversation: TConversationData | null,
): boolean {
    return chatAgent.agent.is_working || Boolean(conversation?.agent_working);
}

/**
 * The line under an agent in the Chat sidebar: whether it waits on you, what
 * it works on, or why you can't reach it, else its kind.
 */
export function chatAgentStatus(
    chatAgent: TChatAgentData,
    conversation: TConversationData | null,
): IChatAgentStatus {
    const { agent, active_run: activeRun } = chatAgent;
    const lastMessage = conversation?.last_message ?? null;
    // Only active agents are listed (`ListChatAgents`), so offline is the one way to be out of reach.
    const isOff = !agent.runtime_is_online;

    if (isPendingApproval(lastMessage)) {
        return { text: 'Waiting for your approval', tone: 'needs-you', isOff };
    }

    if (lastMessage?.kind === 'question' && !lastMessage.is_mine) {
        return { text: 'Asked you a question', tone: 'needs-you', isOff };
    }

    if (isChatAgentWorking(chatAgent, conversation)) {
        const text = activeRun?.task_title
            ? `Working on ${activeRun.task_title}`
            : 'Working';

        return { text, tone: 'working', isOff };
    }

    if (isOff) {
        return { text: 'Computer offline', tone: 'default', isOff };
    }

    const kind = AGENT_KIND_LABELS[agent.kind];

    return {
        text: agent.is_shared ? `Shared · ${kind}` : kind,
        tone: 'default',
        isOff,
    };
}

/**
 * Your direct conversations with agents, by the agent's public id. The list
 * of conversations is fresher than `chat_agents`, which it is read beside.
 */
export function directConversationsByAgent(
    conversations: TConversationData[],
): Map<string, TConversationData> {
    const byAgent = new Map<string, TConversationData>();

    for (const conversation of conversations) {
        const agentPublicId =
            conversation.kind === 'direct'
                ? conversationAgent(conversation)?.agent_public_id
                : null;

        if (agentPublicId) {
            byAgent.set(agentPublicId, conversation);
        }
    }

    return byAgent;
}

/** The agent a direct conversation is with, when it is one in the list. */
export function chatAgentOf(
    chatAgents: TChatAgentData[],
    conversation: TConversationData,
): TChatAgentData | null {
    const agentPublicId =
        conversation.kind === 'direct'
            ? conversationAgent(conversation)?.agent_public_id
            : null;

    return (
        chatAgents.find(
            (chatAgent) => chatAgent.agent.public_id === agentPublicId,
        ) ?? null
    );
}

/** How many faces a sidebar row shows before "+N". */
export const PILE_SIZE = 3;

/**
 * Who a chat or channel row shows: its agents first, then, outside channels,
 * its people. A channel's people are too many to be worth a face each.
 */
export function pileParticipants(
    conversation: TConversationData,
): TParticipantData[] {
    const agents = conversation.participants.filter(
        (participant) => participant.is_agent,
    );

    if (conversation.kind === 'channel') {
        return agents;
    }

    return [
        ...agents,
        ...conversation.participants.filter(
            (participant) => !participant.is_agent,
        ),
    ];
}

/** "Scout (your agent), Anna Larsen", for a pile's label. */
export function participantNames(participants: TParticipantData[]): string {
    return participants
        .map((participant) => {
            const owner = participantOwnerLabel(participant);

            return owner === null
                ? participant.name
                : `${participant.name} (${owner} agent)`;
        })
        .join(', ');
}
