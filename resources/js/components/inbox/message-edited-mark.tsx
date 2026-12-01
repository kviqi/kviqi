import type { TConversationMessageData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

export interface IMessageEditedMarkProps {
    message: TConversationMessageData;
    className?: string;
}

/**
 * "(edited)" beside a message's time, with when it was last edited on hover.
 * Nothing shows for a message that was never edited.
 */
export function MessageEditedMark({
    message,
    className,
}: IMessageEditedMarkProps) {
    if (message.edited_at === null) {
        return null;
    }

    return (
        <span
            suppressHydrationWarning
            title={`Edited ${new Date(message.edited_at).toLocaleString()}`}
            className={cn('text-xs text-muted-foreground', className)}
        >
            (edited)
        </span>
    );
}
