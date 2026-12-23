import type { FormComponentOptions } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { useCallback } from 'react';
import type { ReactNode } from 'react';
import { ConversationMessageList } from '@/components/inbox/conversation-message-list';
import { ConversationReplyForm } from '@/components/inbox/conversation-reply-form';
import { ConversationWorkingAgents } from '@/components/inbox/conversation-working-agents';
import { usePollWhile } from '@/hooks/use-poll-while';
import { useRealtimeConnected } from '@/hooks/use-realtime-connected';
import {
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

export interface IConversationThreadBodyProps {
    conversation: TConversationData;
    messages: TConversationMessageData[];
    /**
     * The props to reload while an agent works and Reverb can't tell us;
     * keep the array stable, such as a module constant.
     */
    pollProps: string[];
    /** Extra options for the reply's visit, from `ConversationReplyForm`. */
    replyVisitOptions?: FormComponentOptions;
    /**
     * The simpler look for a narrow panel: bubbles, smaller text and a plain
     * reply box, with `replyContext` at its top.
     */
    isCompact?: boolean;
    /** What a compact reply box shows above the text, such as the chat's tasks. */
    replyContext?: ReactNode;
    /** Shown in place of the messages while there are none. */
    emptyState?: ReactNode;
}

/**
 * A conversation's messages, the agents working in it, and the reply box:
 * the part Messages and the task list's chat panel share.
 */
export function ConversationThreadBody({
    conversation,
    messages,
    pollProps,
    replyVisitOptions,
    isCompact = false,
    replyContext,
    emptyState,
}: IConversationThreadBodyProps) {
    const isRealtimeConnected = useRealtimeConnected();
    const isGroup = isGroupConversation(conversation);
    const reload = useCallback(async (): Promise<void> => {
        router.reload({ only: pollProps, showProgress: false });
    }, [pollProps]);

    usePollWhile(reload, conversation.agent_working && !isRealtimeConnected);

    return (
        <>
            {emptyState && messages.length === 0 ? (
                emptyState
            ) : (
                <ConversationMessageList
                    key={conversation.public_id}
                    conversationPublicId={conversation.public_id}
                    conversationLabel={conversationTitle(conversation)}
                    isGroup={isGroup}
                    isCompact={isCompact}
                    messages={messages}
                />
            )}
            <ConversationWorkingAgents
                conversation={conversation}
                isCompact={isCompact}
            />
            <ConversationReplyForm
                key={conversation.public_id}
                conversationPublicId={conversation.public_id}
                hint={replyHint(conversation, isCompact)}
                mentionCandidates={
                    isGroup
                        ? conversationMentionCandidates(
                              conversation.participants,
                              conversation.kind === 'channel',
                          )
                        : []
                }
                recipientName={conversationHeading(conversation)}
                visitOptions={replyVisitOptions}
                isCompact={isCompact}
                context={replyContext}
            />
        </>
    );
}
