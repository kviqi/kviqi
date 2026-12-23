import { usePage } from '@inertiajs/react';
import { Fragment, useMemo } from 'react';
import { DayDivider } from '@/components/day-divider';
import { ConversationMessage } from '@/components/inbox/conversation-message';
import { MessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { JumpToNewestButton } from '@/components/jump-to-newest-button';
import { useMessageLinkTarget } from '@/hooks/use-message-link-target';
import { useStickToBottom } from '@/hooks/use-stick-to-bottom';
import {
    continuesPreviousMessage,
    isSameDay,
} from '@/lib/conversation-helpers';
import type { TConversationMessageData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

export interface IConversationMessageListProps {
    conversationPublicId: string;
    /** Where the messages appear, such as the chat's title. */
    conversationLabel: string;
    /** A chat or channel, where agents' messages say whose agent wrote them. */
    isGroup: boolean;
    /** The simpler look for a narrow panel. */
    isCompact?: boolean;
    messages: TConversationMessageData[];
}

/**
 * The messages of a conversation, grouped by day and by author. It opens at
 * the newest, or at the one a link points at, and follows new messages while
 * you are at the bottom. Mount it once per conversation (key it by its id).
 */
export function ConversationMessageList({
    conversationPublicId,
    conversationLabel,
    isGroup,
    isCompact = false,
    messages,
}: IConversationMessageListProps) {
    const { props } = usePage<{ quick_reactions: string[] }>();
    const viewerName = props.auth.user.name;
    const listContext = useMemo(
        () => ({
            quickReactions: props.quick_reactions,
            viewerName,
            conversationLabel,
            isGroup,
            isCompact,
        }),
        [
            props.quick_reactions,
            viewerName,
            conversationLabel,
            isGroup,
            isCompact,
        ],
    );
    const linkedMessageId = useMessageLinkTarget(conversationPublicId);
    const newestMessage = messages.at(-1);
    const { scrollRef, contentRef, onScroll, hasNewBelow, jumpToBottom } =
        useStickToBottom({
            newestKey: newestMessage?.public_id ?? null,
            newestIsMine: newestMessage?.is_mine ?? false,
            startsAtBottom: !messages.some(
                (message) => message.public_id === linkedMessageId,
            ),
        });

    return (
        <MessageListContext.Provider value={listContext}>
            <div className="relative flex min-h-0 flex-1 flex-col">
                <div
                    ref={scrollRef}
                    onScroll={onScroll}
                    className={cn(
                        'min-h-0 flex-1 overflow-y-auto pt-3 pb-3',
                        !isCompact && 'sm:pt-6',
                    )}
                    role="log"
                    aria-live="polite"
                    aria-label="Messages"
                >
                    <div ref={contentRef}>
                        {messages.length > 0 ? (
                            messages.map((message, index) => {
                                const previous = messages[index - 1];
                                const startsDay =
                                    !previous ||
                                    !isSameDay(
                                        previous.created_at,
                                        message.created_at,
                                    );

                                return (
                                    <Fragment key={message.public_id}>
                                        {startsDay ? (
                                            <DayDivider
                                                iso={message.created_at}
                                                className="my-3 px-5"
                                            />
                                        ) : null}
                                        <ConversationMessage
                                            message={message}
                                            isContinuation={continuesPreviousMessage(
                                                previous,
                                                message,
                                            )}
                                            isHighlighted={
                                                message.public_id ===
                                                linkedMessageId
                                            }
                                        />
                                    </Fragment>
                                );
                            })
                        ) : (
                            <p className="px-4 py-8 text-center text-sm text-muted-foreground">
                                No messages yet. Say hello below.
                            </p>
                        )}
                    </div>
                </div>
                {hasNewBelow ? (
                    <JumpToNewestButton
                        label="New messages"
                        onClick={jumpToBottom}
                    />
                ) : null}
            </div>
        </MessageListContext.Provider>
    );
}
