import type { KeyboardEvent, RefObject } from 'react';
import type { useMentionAtCursor } from '@/hooks/use-mention-at-cursor';
import { isPlainEnter } from '@/lib/composer-keys';

export interface IConversationReplyTextareaProps {
    textareaRef: RefObject<HTMLTextAreaElement | null>;
    mention: ReturnType<typeof useMentionAtCursor>;
    /** `@` lists who to tag; only in chats and channels. */
    canMention: boolean;
    recipientName: string;
    /** The line that says what sending does. */
    hintId: string;
    processing: boolean;
    hasError: boolean;
    className: string;
}

/** The reply's text: Enter sends, and `@` lists who to tag. */
export function ConversationReplyTextarea({
    textareaRef,
    mention,
    canMention,
    recipientName,
    hintId,
    processing,
    hasError,
    className,
}: IConversationReplyTextareaProps) {
    const handleKeyDown = (event: KeyboardEvent<HTMLTextAreaElement>): void => {
        if (mention.handleKeyDown(event)) {
            return;
        }

        if (isPlainEnter(event)) {
            event.preventDefault();
            event.currentTarget.form?.requestSubmit();
        }
    };

    return (
        <>
            <label htmlFor="conversation-reply" className="sr-only">
                Message {recipientName}
            </label>
            <textarea
                ref={textareaRef}
                id="conversation-reply"
                name="body"
                rows={2}
                required
                placeholder={`Message ${recipientName}`}
                readOnly={processing}
                aria-invalid={hasError ? true : undefined}
                aria-describedby={hintId}
                {...mention.textareaProps}
                onKeyDown={handleKeyDown}
                onInput={canMention ? () => mention.sync() : undefined}
                onBlur={mention.close}
                className={className}
            />
        </>
    );
}
