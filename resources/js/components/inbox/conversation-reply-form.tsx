import type { FormComponentOptions } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useRef } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { AskAgentChips } from '@/components/inbox/ask-agent-chips';
import {
    COMPACT_COMPOSER_FORM_CLASS,
    COMPACT_COMPOSER_TEXTAREA_CLASS,
    CompactComposerBox,
} from '@/components/inbox/compact-composer-box';
import { ComposerFormatToolbar } from '@/components/inbox/composer-format-toolbar';
import { ConversationMentionList } from '@/components/inbox/conversation-mention-list';
import { ConversationReplyActions } from '@/components/inbox/conversation-reply-actions';
import { ConversationReplyTextarea } from '@/components/inbox/conversation-reply-textarea';
import InputError from '@/components/input-error';
import { useMentionAtCursor } from '@/hooks/use-mention-at-cursor';
import type { IConversationMentionCandidate } from '@/lib/conversation-mentions';
import { store as storeMessage } from '@/routes/inbox/messages';

const MAX_SUGGESTIONS = 8;
const HINT_ID = 'conversation-reply-hint';

const TEXTAREA_CLASS =
    'block max-h-60 min-h-12 w-full resize-none bg-transparent px-3 py-2.5 text-[15px] outline-none placeholder:text-muted-foreground max-md:field-sizing-content max-md:max-h-36 max-md:min-h-11 max-md:min-w-0 max-md:flex-1';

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
    /** Without the formatting buttons, and Send beside the text. */
    isCompact?: boolean;
    /** Sits above the text in a compact box, such as the chat's tasks. */
    context?: ReactNode;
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
    isCompact = false,
    context,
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

    const askChips = <AskAgentChips agents={askAgents} onAsk={ask} />;
    const onMention = mentionCandidates.length > 0 ? mention.start : undefined;

    const messageField = (processing: boolean, hasError: boolean) => (
        <ConversationReplyTextarea
            textareaRef={textareaRef}
            mention={mention}
            canMention={mentionCandidates.length > 0}
            recipientName={recipientName}
            hintId={HINT_ID}
            processing={processing}
            hasError={hasError}
            className={
                isCompact ? COMPACT_COMPOSER_TEXTAREA_CLASS : TEXTAREA_CLASS
            }
        />
    );

    return (
        <Form
            {...storeMessage.form(conversationPublicId)}
            options={{ preserveScroll: true, ...visitOptions }}
            resetOnSuccess
            onError={() => toast.error('Your reply was not sent')}
            className={
                isCompact
                    ? COMPACT_COMPOSER_FORM_CLASS
                    : 'relative px-2 pt-1 pb-2 sm:px-5 sm:pb-4'
            }
        >
            {({ processing, errors }) => (
                <>
                    <ConversationMentionList mention={mention} />
                    {isCompact ? (
                        <CompactComposerBox
                            context={
                                <>
                                    {context}
                                    {askAgents.length > 0 ? (
                                        <div className="basis-full pt-1.5">
                                            {askChips}
                                        </div>
                                    ) : null}
                                </>
                            }
                            hintId={HINT_ID}
                            hint={hint}
                            processing={processing}
                            onMention={onMention}
                        >
                            {messageField(processing, Boolean(errors.body))}
                        </CompactComposerBox>
                    ) : (
                        // On phones it is one row, the text beside @ and Send, without the formatting buttons.
                        <div className="overflow-hidden rounded-[10px] border border-input bg-background shadow-xs transition-colors focus-within:border-muted-foreground/60 max-md:flex max-md:flex-wrap max-md:items-end">
                            <ComposerFormatToolbar textareaRef={textareaRef} />
                            {messageField(processing, Boolean(errors.body))}
                            {askChips}
                            <ConversationReplyActions
                                hintId={HINT_ID}
                                hint={hint}
                                processing={processing}
                                onMention={onMention}
                            />
                        </div>
                    )}
                    <InputError message={errors.body} className="mt-1" />
                </>
            )}
        </Form>
    );
}
