import { AgentNowBar } from '@/components/inbox/agent-now-bar';
import { ConversationAgentsBar } from '@/components/inbox/conversation-agents-bar';
import type { TChatAgentData } from '@/lib/chat-agents';
import { isGroupConversation } from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IConversationContextBarProps {
    conversation: TConversationData;
    chatAgent: TChatAgentData | null;
}

/**
 * Under a conversation's header: what the agent you chat with is working on,
 * or the agents in a chat or channel. Nothing for a person.
 */
export function ConversationContextBar({
    conversation,
    chatAgent,
}: IConversationContextBarProps) {
    if (isGroupConversation(conversation)) {
        return <ConversationAgentsBar conversation={conversation} />;
    }

    // Answering here with no task to name: the working row above the reply box says so.
    const isOnlyAnsweringHere =
        conversation.agent_working && !chatAgent?.active_run?.task_title;

    return chatAgent?.agent.is_working && !isOnlyAnsweringHere ? (
        <AgentNowBar
            chatAgent={chatAgent}
            isAnsweringHere={conversation.agent_working}
        />
    ) : null;
}
