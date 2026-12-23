import { ConversationMessageContent } from '@/components/inbox/conversation-message-content';
import { ConversationMessageHeader } from '@/components/inbox/conversation-message-header';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { MessageEditedMark } from '@/components/inbox/message-edited-mark';
import { RelativeTime } from '@/components/relative-time';
import { UserAvatar } from '@/components/user-avatar';
import { cn } from '@/lib/utils';

/** The message text's size, over the smaller text the markdown view uses. */
const TEXT_CLASS =
    'mt-0.5 text-[15px] leading-normal [&_ol]:text-[15px] [&_p]:text-[15px] [&_ul]:text-[15px]';

export interface IConversationMessageStandardProps {
    /** Follows a message by the same author, so it leaves out the avatar and name. */
    isContinuation: boolean;
}

/** A message as Messages shows it: the avatar in its own column, then the name, time and text. */
export function ConversationMessageStandard({
    isContinuation,
}: IConversationMessageStandardProps) {
    const { message } = useMessageActionsContext();

    return (
        <>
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
                <ConversationMessageContent textClassName={TEXT_CLASS} />
            </div>
        </>
    );
}
