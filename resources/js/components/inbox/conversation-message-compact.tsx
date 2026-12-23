import { ConversationMessageContent } from '@/components/inbox/conversation-message-content';
import { ConversationMessageHeader } from '@/components/inbox/conversation-message-header';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { MessageEditedMark } from '@/components/inbox/message-edited-mark';
import { RelativeTime } from '@/components/relative-time';
import { UserAvatar } from '@/components/user-avatar';
import { cn } from '@/lib/utils';

const TEXT_CLASS =
    'text-sm/normal [&_ol]:text-sm/normal [&_p]:text-sm/normal [&_ul]:text-sm/normal';

const BUBBLE_CLASS = `${TEXT_CLASS} rounded-[14px] rounded-br-[4px] bg-primary/10 px-3 py-2 dark:bg-primary/25`;

export interface IConversationMessageCompactProps {
    /** Follows a message by the same author, so it leaves out the avatar and name. */
    isContinuation: boolean;
}

/**
 * A message in a narrow panel. Yours is a bubble on the right, with its time
 * on hover; anyone else's uses the full width, under a small avatar and name.
 */
export function ConversationMessageCompact({
    isContinuation,
}: IConversationMessageCompactProps) {
    const { message, isEditing } = useMessageActionsContext();
    const { isGroup } = useMessageListContext();

    if (message.is_mine) {
        return (
            <div className="flex min-w-0 flex-1 items-end justify-end gap-2">
                {isEditing ? null : (
                    <span className="flex shrink-0 flex-col items-end text-[11px]">
                        <MessageEditedMark
                            message={message}
                            className="text-[11px]"
                        />
                        <RelativeTime
                            value={message.created_at}
                            format="clock"
                            className="invisible text-[11px] group-focus-within:visible group-hover:visible"
                        />
                    </span>
                )}
                <div
                    className={cn(
                        'flex min-w-0 flex-col',
                        isEditing
                            ? 'flex-1'
                            : 'max-w-[84%] items-end *:max-w-full',
                    )}
                >
                    <ConversationMessageContent textClassName={BUBBLE_CLASS} />
                </div>
            </div>
        );
    }

    return (
        <div className="min-w-0 flex-1">
            {isContinuation ? (
                <MessageEditedMark message={message} />
            ) : (
                <div className="mb-1.5 flex items-center gap-[7px]">
                    <UserAvatar
                        user={message.author}
                        variant="tile"
                        className={cn(
                            'size-5 shrink-0 text-[11px]',
                            message.author.is_agent
                                ? 'rounded-[6px]'
                                : 'rounded-full',
                        )}
                    />
                    <ConversationMessageHeader
                        message={message}
                        nameClassName="text-[13px]"
                        hidesAgentTag={!isGroup}
                    />
                </div>
            )}
            <ConversationMessageContent textClassName={TEXT_CLASS} />
        </div>
    );
}
