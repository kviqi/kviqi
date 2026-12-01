import { ConversationMessageRow } from '@/components/inbox/conversation-message-row';
import { MessageActionsProvider } from '@/components/inbox/message-actions/message-actions-provider';
import type { TConversationMessageData } from '@/lib/conversation-helpers';

export interface IConversationMessageProps {
    message: TConversationMessageData;
    /** Follows a message by the same author, so it leaves out the avatar and name. */
    isContinuation?: boolean;
    /** Opened from a link to this message; tinted for a moment. */
    isHighlighted?: boolean;
}

/**
 * One message with its actions: reactions, the hover bar and menu, and
 * editing your own in place.
 */
export function ConversationMessage({
    message,
    isContinuation = false,
    isHighlighted = false,
}: IConversationMessageProps) {
    return (
        <MessageActionsProvider message={message}>
            <ConversationMessageRow
                isContinuation={isContinuation}
                isHighlighted={isHighlighted}
            />
        </MessageActionsProvider>
    );
}
