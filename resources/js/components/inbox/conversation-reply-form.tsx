import type { FormComponentOptions } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useRef } from 'react';
import type { KeyboardEvent } from 'react';
import { toast } from 'sonner';
import { AskAgentChips } from '@/components/inbox/ask-agent-chips';
import { ComposerFormatToolbar } from '@/components/inbox/composer-format-toolbar';
import { ConversationMentionList } from '@/components/inbox/conversation-mention-list';
import { ConversationReplyActions } from '@/components/inbox/conversation-reply-actions';
import InputError from '@/components/input-error';
import { useMentionAtCursor } from '@/hooks/use-mention-at-cursor';
import { isPlainEnter } from '@/lib/composer-keys';
import type { IConversationMentionCandidate } from '@/lib/conversation-mentions';
import { store as storeMessage } from '@/routes/inbox/messages';

const MAX_SUGGESTIONS = 8;

export interface IConversationReplyFormProps {
    conversationPublicId: string;
    /** What sending does, from `replyHint()`. */
    hint: string;
    /** Who `@` can tag; the list shows only in chats and channels. */
    mentionCandidates: IConversationMentionCandidate[];
    /** Who the reply goes to, for the placeholder: "#errors", "Anna Holm". */
    recipientName: string;
    /**
     * Extra options for the send's visit, such as `preserveState` where the
     * reply box sits on another page that must keep its state.
     */
    visitOptions?: FormComponentOptions;
}

/**
 * The reply box under a conversation: formatting buttons, the text, and send.
 * In chats and channels, `@` lists who to tag, and "Ask" buttons tag the
 * agents that answer. Enter sends with a fine
 * pointer; Shift+Enter, Enter while composing text, and Enter on touch
 * devices add a new line, where the send button sends.
 */
export function ConversationReplyForm({
    conversationPublicId,
    hint,
    mentionCandidates,
    recipientName,
    visitOptions,
}: IConversationReplyFormProps) {
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const mention = useMentionAtCursor({
        textareaRef,
        candidates: mentionCandidates,
        maxSuggestions: MAX_SUGGESTIONS,
    });

    const askAgents = mentionCandidates.filter(
        (candidate) => candidate.is_agent && candidate.willAnswer,
    );
    const ask = (agent: IConversationMentionCandidate): void => {
        mention.start();
        mention.select(agent);
    };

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
        <Form
            {...storeMessage.form(conversationPublicId)}
            options={{ preserveScroll: true, ...visitOptions }}
            resetOnSuccess
            onError={() => toast.error('Your reply was not sent')}
            className="relative px-2 pt-1 pb-2 sm:px-5 sm:pb-4"
        >
            {({ processing, errors }) => (
                <>
                    <ConversationMentionList mention={mention} />
                    {/* On phones it is one row, the text beside @ and Send, without the formatting buttons. */}
                    <div className="overflow-hidden rounded-[10px] border border-input bg-background shadow-xs transition-colors focus-within:border-muted-foreground/60 max-md:flex max-md:flex-wrap max-md:items-end">
                        <ComposerFormatToolbar textareaRef={textareaRef} />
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
                            aria-invalid={errors.body ? true : undefined}
                            aria-describedby="conversation-reply-hint"
                            {...mention.textareaProps}
                            onKeyDown={handleKeyDown}
                            onInput={
                                mentionCandidates.length > 0
                                    ? () => mention.sync()
                                    : undefined
                            }
                            onBlur={mention.close}
                            className="block max-h-60 min-h-12 w-full resize-none bg-transparent px-3 py-2.5 text-[15px] outline-none placeholder:text-muted-foreground max-md:field-sizing-content max-md:max-h-36 max-md:min-h-11 max-md:min-w-0 max-md:flex-1"
                        />
                        <AskAgentChips agents={askAgents} onAsk={ask} />
                        <ConversationReplyActions
                            hintId="conversation-reply-hint"
                            hint={hint}
                            processing={processing}
                            onMention={
                                mentionCandidates.length > 0
                                    ? mention.start
                                    : undefined
                            }
                        />
                    </div>
                    <InputError message={errors.body} className="mt-1" />
                </>
            )}
        </Form>
    );
}
