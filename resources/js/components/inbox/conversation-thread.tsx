import { useState } from 'react';
import { ConversationContextBar } from '@/components/inbox/conversation-context-bar';
import { ConversationDetailsPanel } from '@/components/inbox/conversation-details-panel';
import { ConversationHeader } from '@/components/inbox/conversation-header';
import { ConversationThreadBody } from '@/components/inbox/conversation-thread-body';
import { useConversationDetailsOpen } from '@/hooks/use-conversation-details-open';
import { useLazyPageProp } from '@/hooks/use-lazy-page-prop';
import type { TAgentData } from '@/lib/agent-kinds';
import type { TChatAgentData } from '@/lib/chat-agents';
import { conversationAgent } from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TConversationMessageData,
} from '@/lib/conversation-helpers';

export interface IConversationThreadProps {
    conversation: TConversationData;
    messages: TConversationMessageData[];
    /** The agent a direct chat is with, from the Chat sidebar's list. */
    chatAgent?: TChatAgentData | null;
}

/** The width from which details sit beside the chat (Tailwind's `xl`). */
const DETAILS_PANEL_QUERY = '(min-width: 80rem)';

/** What picks up the answer while an agent works, when Reverb can't tell us. */
const POLL_PROPS = [
    'conversation',
    'messages',
    'conversations',
    'chat_agents',
    'agent_runs',
];

/**
 * One conversation: its header (with what an agent you chat with is working
 * on, or the agents in a chat or channel), messages, the agent's working
 * state, the reply box, and its details (a closable panel on wide screens, a sheet on
 * narrower ones).
 */
export function ConversationThread({
    conversation,
    messages,
    chatAgent = null,
}: IConversationThreadProps) {
    const { value: agents } = useLazyPageProp<TAgentData[]>('agents');
    const { isDetailsOpen, setDetailsOpen } = useConversationDetailsOpen();
    const [isSheetOpen, setIsSheetOpen] = useState(false);
    const agentParticipant = conversationAgent(conversation);
    const agent =
        agents?.find(
            (usable) => usable.public_id === agentParticipant?.agent_public_id,
        ) ?? null;

    const toggleDetails = (): void => {
        if (window.matchMedia(DETAILS_PANEL_QUERY).matches) {
            setDetailsOpen(!isDetailsOpen);
        } else {
            setIsSheetOpen(true);
        }
    };

    return (
        <section
            aria-label="Conversation"
            className="flex h-full min-h-0 min-w-0 flex-1 bg-background"
        >
            <div className="flex min-w-0 flex-1 flex-col">
                <ConversationHeader
                    conversation={conversation}
                    agent={agent}
                    chatAgent={chatAgent}
                    onToggleDetails={toggleDetails}
                />
                <ConversationContextBar
                    conversation={conversation}
                    chatAgent={chatAgent}
                />
                <ConversationThreadBody
                    conversation={conversation}
                    messages={messages}
                    pollProps={POLL_PROPS}
                />
            </div>
            <ConversationDetailsPanel
                conversation={conversation}
                agent={agent}
                isPanelOpen={isDetailsOpen}
                onClosePanel={() => setDetailsOpen(false)}
                isSheetOpen={isSheetOpen}
                onSheetOpenChange={setIsSheetOpen}
            />
        </section>
    );
}
