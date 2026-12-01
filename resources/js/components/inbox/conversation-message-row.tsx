import { useState } from 'react';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { ApprovalCard } from '@/components/inbox/approval-card';
import { ConversationMessageHeader } from '@/components/inbox/conversation-message-header';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { MessageEditForm } from '@/components/inbox/message-actions/message-edit-form';
import { MessageHoverToolbar } from '@/components/inbox/message-actions/message-hover-toolbar';
import { MessageReactions } from '@/components/inbox/message-actions/message-reactions';
import { MessageEditedMark } from '@/components/inbox/message-edited-mark';
import { MessageTaskLink } from '@/components/inbox/message-task-link';
import { RelativeTime } from '@/components/relative-time';
import { UserAvatar } from '@/components/user-avatar';
import { useMessageMenuTriggers } from '@/hooks/use-message-menu-triggers';
import { cn } from '@/lib/utils';

export interface IConversationMessageRowProps {
    /** Follows a message by the same author, so it leaves out the avatar and name. */
    isContinuation: boolean;
    /** Opened from a link to this message; tinted for a moment. */
    isHighlighted: boolean;
}

/** The message text's size, over the smaller text the markdown view uses. */
const BODY_CLASS =
    'space-y-2 text-[15px] leading-normal [&_ol]:text-[15px] [&_p]:text-[15px] [&_ul]:text-[15px]';

/**
 * One message, Slack-style: a square avatar, the name and time, the text,
 * its reactions, and on hover a bar of actions. The bar mounts the first time
 * the message is hovered or focused, so a long conversation stays light.
 * Right-click, a long press, Shift+F10 or the menu key opens the message menu.
 */
export function ConversationMessageRow({
    isContinuation,
    isHighlighted,
}: IConversationMessageRowProps) {
    const { message, isMenuOpen, isEditing } = useMessageActionsContext();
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
                'group relative flex gap-3 px-4 transition-colors duration-500 outline-none hover:bg-muted focus-visible:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset sm:px-5',
                // A long press opens the menu, not the phone's own text callout.
                !isEditing &&
                    'pointer-coarse:select-none pointer-coarse:[-webkit-touch-callout:none]',
                isContinuation ? 'py-0.5' : 'mt-1 pt-2 pb-1',
                isMenuOpen && 'bg-muted',
                isHighlighted && 'animate-message-flash',
                isEditing &&
                    'bg-messages-highlight hover:bg-messages-highlight',
            )}
        >
            <div className="flex w-9 shrink-0 flex-col items-center">
                {isContinuation ? (
                    <>
                        <RelativeTime
                            value={message.created_at}
                            format="clock"
                            className="invisible pt-1 text-[0.625rem] group-focus-within:visible group-hover:visible"
                        />
                        <MessageEditedMark
                            message={message}
                            className="text-[0.625rem] whitespace-nowrap"
                        />
                    </>
                ) : (
                    <UserAvatar
                        user={message.author}
                        variant="tile"
                        className={cn(
                            'size-9 text-[13px]',
                            message.author.is_agent
                                ? 'rounded-lg'
                                : 'rounded-full',
                        )}
                    />
                )}
            </div>
            <div className="min-w-0 flex-1">
                {isContinuation ? null : (
                    <ConversationMessageHeader message={message} />
                )}
                {isEditing ? (
                    <MessageEditForm />
                ) : message.approval ? (
                    <div className="mt-1 max-w-2xl">
                        <ApprovalCard
                            approval={message.approval}
                            summary={message.body}
                            proposerName={message.author.name}
                        />
                    </div>
                ) : (
                    <TaskDescriptionView
                        value={message.body}
                        emptyText=""
                        className={cn('mt-0.5', BODY_CLASS)}
                    />
                )}
                {message.task && !message.approval ? (
                    <div className="pt-1">
                        <MessageTaskLink task={message.task} />
                    </div>
                ) : null}
                <MessageReactions />
            </div>
            {hasToolbar && !isEditing ? <MessageHoverToolbar /> : null}
        </article>
    );
}
