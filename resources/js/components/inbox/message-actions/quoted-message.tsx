import type { TConversationMessageData } from '@/lib/conversation-helpers';

export interface IQuotedMessageProps {
    message: TConversationMessageData;
    /** Where the message appears, beside the author. */
    conversationLabel: string;
}

/**
 * A message quoted in a dialog: who wrote it, where, and its text.
 */
export function QuotedMessage({
    message,
    conversationLabel,
}: IQuotedMessageProps) {
    return (
        <blockquote className="border-l-[3px] border-border py-1 pl-3 text-sm leading-normal text-muted-foreground">
            <p>
                <strong className="font-semibold text-foreground">
                    {message.author.name}
                </strong>{' '}
                · {conversationLabel}
            </p>
            <p className="line-clamp-3 whitespace-pre-wrap">{message.body}</p>
        </blockquote>
    );
}
