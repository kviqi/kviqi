import { useState } from 'react';
import { ConversationMessageCompact } from '@/components/inbox/conversation-message-compact';
import { ConversationMessageStandard } from '@/components/inbox/conversation-message-standard';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { MessageHoverToolbar } from '@/components/inbox/message-actions/message-hover-toolbar';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { useMessageMenuTriggers } from '@/hooks/use-message-menu-triggers';
import { cn } from '@/lib/utils';

export interface IConversationMessageRowProps {
    /** Follows a message by the same author, so it leaves out the avatar and name. */
    isContinuation: boolean;
    /** Opened from a link to this message; tinted for a moment. */
    isHighlighted: boolean;
}

/**
 * One message, Slack-style, or the simpler look of a narrow panel, and on
 * hover a bar of actions. The bar mounts the first time
 * the message is hovered or focused, so a long conversation stays light.
 * Right-click, a long press, Shift+F10 or the menu key opens the message menu.
 */
export function ConversationMessageRow({
    isContinuation,
    isHighlighted,
}: IConversationMessageRowProps) {
    const { message, isMenuOpen, isEditing } = useMessageActionsContext();
    const { isCompact } = useMessageListContext();
    const menuTriggers = useMessageMenuTriggers();
    const [hasToolbar, setHasToolbar] = useState(false);
    const showToolbar = () => setHasToolbar(true);

    return (
        <article
            id={`message-${message.public_id}`}
            tabIndex={0}
            aria-label={`Message from ${message.author.name}`}
            {...menuTriggers}
            onPointerEnter={showToolbar}
            onFocus={showToolbar}
            className={cn(
                'group relative flex gap-3 px-4 transition-colors duration-500 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset sm:px-5',
                // A long press opens the menu, not the phone's own text callout.
                !isEditing &&
                    'pointer-coarse:select-none pointer-coarse:[-webkit-touch-callout:none]',
                !isCompact && 'hover:bg-muted focus-visible:bg-muted',
                isContinuation && 'py-0.5',
                !isContinuation && (isCompact ? 'pt-4 pb-1' : 'mt-1 pt-2 pb-1'),
                isMenuOpen && 'bg-muted',
                isHighlighted && 'animate-message-flash',
                isEditing &&
                    'bg-messages-highlight hover:bg-messages-highlight',
            )}
        >
            {isCompact ? (
                <ConversationMessageCompact isContinuation={isContinuation} />
            ) : (
                <ConversationMessageStandard isContinuation={isContinuation} />
            )}
            {hasToolbar && !isEditing ? <MessageHoverToolbar /> : null}
        </article>
    );
}
