import { SendHorizontal } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

export interface IConversationReplyActionsProps {
    /** The id the reply box's `aria-describedby` points at. */
    hintId: string;
    /** What a reply here does, such as "Tag your agent with @ to get an answer." */
    hint: string;
    processing: boolean;
    /** Types an `@`; only in chats and channels. */
    onMention?(): void;
}

/**
 * Under the reply box: `@`, what sending does, and Send. On phones `@` and
 * Send sit beside the text and what sending does goes under it.
 */
export function ConversationReplyActions({
    hintId,
    hint,
    processing,
    onMention,
}: IConversationReplyActionsProps) {
    return (
        <div className="flex items-center gap-2 px-2 pb-2 max-md:contents">
            {onMention ? (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={onMention}
                    aria-label="Mention someone"
                    title="Mention someone"
                    className="size-11 shrink-0 text-base md:size-8"
                >
                    @
                </Button>
            ) : null}
            <p
                id={hintId}
                className="min-w-0 flex-1 px-1 text-xs text-muted-foreground max-md:order-last max-md:basis-full max-md:px-3 max-md:pb-1.5"
            >
                <span className="hidden pointer-fine:inline">
                    Enter to send, Shift + Enter for a new line.{' '}
                </span>
                {hint}
            </p>
            <Button
                type="submit"
                size="icon"
                disabled={processing}
                aria-label="Send"
                className="size-10 shrink-0 rounded-md max-md:m-0.5 md:h-8 md:w-9"
            >
                {processing ? <Spinner /> : <SendHorizontal aria-hidden />}
            </Button>
        </div>
    );
}
