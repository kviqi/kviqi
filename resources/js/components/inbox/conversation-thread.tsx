import { router } from '@inertiajs/react';
import { useState } from 'react';
import { AgentWorkingRow } from '@/components/inbox/agent-working-row';
import { ConversationContextBar } from '@/components/inbox/conversation-context-bar';
import { ConversationDetailsPanel } from '@/components/inbox/conversation-details-panel';
import { ConversationHeader } from '@/components/inbox/conversation-header';
import { ConversationMessageList } from '@/components/inbox/conversation-message-list';
import { ConversationReplyForm } from '@/components/inbox/conversation-reply-form';
import { useConversationDetailsOpen } from '@/hooks/use-conversation-details-open';
import { useLazyPageProp } from '@/hooks/use-lazy-page-prop';
import { usePollWhile } from '@/hooks/use-poll-while';
import { useRealtimeConnected } from '@/hooks/use-realtime-connected';
import type { TAgentData } from '@/lib/agent-kinds';
import type { TChatAgentData } from '@/lib/chat-agents';
import {
    conversationAgent,
    conversationHeading,
    conversationTitle,
    isGroupConversation,
    replyHint,
} from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TConversationMessageData,
} from '@/lib/conversation-helpers';
import { conversationMentionCandidates } from '@/lib/conversation-mentions';

export interface IConversationThreadProps {
    conversation: TConversationData;
    messages: TConversationMessageData[];
    /** The agent a direct chat is with, from the Chat sidebar's list. */
    chatAgent?: TChatAgentData | null;
}

/** The width from which details sit beside the chat (Tailwind's `xl`). */
const DETAILS_PANEL_QUERY = '(min-width: 80rem)';

/** Picks up the answer while an agent works, when Reverb can't tell us. */
const reloadConversation = async (): Promise<void> => {
    router.reload({
        only: [
            'conversation',
            'messages',
            'conversations',
            'chat_agents',
            'agent_runs',
        ],
        showProgress: false,
    });
};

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
    const isRealtimeConnected = useRealtimeConnected();
    const agentParticipant = conversationAgent(conversation);
    const title = conversationTitle(conversation);
    const isGroup = isGroupConversation(conversation);
    const agent =
        agents?.find(
            (usable) => usable.public_id === agentParticipant?.agent_public_id,
        ) ?? null;

    usePollWhile(
        reloadConversation,
        conversation.agent_working && !isRealtimeConnected,
    );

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
                <ConversationMessageList
                    key={conversation.public_id}
                    conversationPublicId={conversation.public_id}
                    conversationLabel={title}
                    isGroup={isGroup}
                    messages={messages}
                />
                {conversation.working_agents.map((working) => {
                    const participant = conversation.participants.find(
                        (candidate) =>
                            candidate.agent_public_id ===
                            working.agent_public_id,
                    );

                    return (
                        <AgentWorkingRow
                            key={working.agent_public_id}
                            agent={{
                                name: participant?.name ?? 'An agent',
                                avatar_emoji: participant?.avatar_emoji ?? null,
                            }}
                            isWaiting={working.is_waiting}
                            runPublicId={working.run_public_id}
                        />
                    );
                })}
                <ConversationReplyForm
                    key={conversation.public_id}
                    conversationPublicId={conversation.public_id}
                    hint={replyHint(conversation)}
                    mentionCandidates={
                        isGroup
                            ? conversationMentionCandidates(
                                  conversation.participants,
                                  conversation.kind === 'channel',
                              )
                            : []
                    }
                    recipientName={conversationHeading(conversation)}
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
