import { useEffect } from 'react';
import type { FormEvent, ReactNode } from 'react';
import type { TContainerMemberData } from '@/components/containers/types';
import InputError from '@/components/input-error';
import {
    COMPOSER_TEXTAREA_CLASS,
    COMPOSER_TOOL_BUTTON_CLASS,
    ComposerBox,
    ComposerCancelAndSubmit,
    ComposerSendButton,
    submitOnModEnter,
} from '@/components/task-comments/composer-box';
import { MentionSuggestionList } from '@/components/task-comments/mention-suggestion-list';
import type { ITaskCommentBodyPayload } from '@/components/task-comments/task-comment-context';
import { useReportComposerDraft } from '@/hooks/use-composer-drafts';
import { useTaskCommentDraft } from '@/hooks/use-task-comment-draft';
import { clipboardImageFiles } from '@/lib/clipboard-files';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';

export interface ITaskCommentComposerProps {
    members: TContainerMemberData[];
    placeholder?: string;
    submitLabel?: string;
    processing?: boolean;
    autoFocus?: boolean;
    errors?: Record<string, string>;
    initialBody?: string;
    initialMentions?: TTaskCommentData['mentions'];
    /** Shown first in the toolbar, such as the Comment / Ask an agent switch. */
    toolbarStart?: ReactNode;
    /** With a cancel, the toolbar ends in Cancel and a worded button. */
    onCancel?: () => void;
    /** After the @ button, such as a way to attach a file. */
    attachment?: ReactNode;
    /** Called when clipboard images are pasted into the comment box. */
    onPasteFiles?(files: File[]): void;
    onSubmit(payload: ITaskCommentBodyPayload): Promise<boolean> | boolean;
}

const NO_MENTIONS: TTaskCommentData['mentions'] = [];

/**
 * Writes, replies to or edits a comment. Type @ (or press the @ button) to
 * mention someone or an agent; Ctrl or Cmd with Enter sends.
 */
export function TaskCommentComposer({
    members,
    placeholder = 'Write a comment… Use @ to mention someone or an agent',
    submitLabel = 'Send comment',
    processing = false,
    autoFocus = false,
    errors = {},
    initialBody = '',
    initialMentions = NO_MENTIONS,
    toolbarStart,
    onCancel,
    attachment,
    onPasteFiles,
    onSubmit,
}: ITaskCommentComposerProps) {
    const draft = useTaskCommentDraft(members, initialBody, initialMentions);
    const { textareaRef } = draft;
    const canSend = draft.body.trim() !== '' && !processing;

    useReportComposerDraft(draft.body.trim() !== initialBody.trim());

    useEffect(() => {
        if (autoFocus) {
            textareaRef.current?.focus();
        }
    }, [autoFocus, textareaRef]);

    const handleSubmit = async (
        event: FormEvent<HTMLFormElement>,
    ): Promise<void> => {
        event.preventDefault();

        if (!canSend) {
            return;
        }

        const success = await onSubmit({
            body: draft.body.trim(),
            mentioned_user_emails:
                draft.mentionEmails.length > 0 ? draft.mentionEmails : null,
        });

        if (success) {
            draft.reset();
        }
    };

    return (
        <form onSubmit={(event) => void handleSubmit(event)}>
            <ComposerBox
                toolbar={
                    <>
                        {toolbarStart}
                        <button
                            type="button"
                            aria-label="Mention someone or an agent"
                            title="Mention someone or an agent"
                            onClick={draft.mention.start}
                            className={COMPOSER_TOOL_BUTTON_CLASS}
                        >
                            @
                        </button>
                        {attachment}
                        {onCancel ? (
                            <ComposerCancelAndSubmit
                                submitLabel={submitLabel}
                                processing={processing}
                                disabled={!canSend}
                                onCancel={onCancel}
                            />
                        ) : (
                            <ComposerSendButton
                                label={submitLabel}
                                processing={processing}
                                disabled={!canSend}
                            />
                        )}
                    </>
                }
            >
                <textarea
                    ref={textareaRef}
                    value={draft.body}
                    aria-label={placeholder}
                    onChange={(event) => draft.changeBody(event.target.value)}
                    {...draft.mention.textareaProps}
                    onKeyDown={(event) => {
                        if (!draft.mention.handleKeyDown(event)) {
                            submitOnModEnter(event);
                        }
                    }}
                    onPaste={(event) => {
                        if (!onPasteFiles) {
                            return;
                        }

                        const images = clipboardImageFiles(event.clipboardData);

                        if (images.length === 0) {
                            return;
                        }

                        event.preventDefault();
                        event.stopPropagation();
                        onPasteFiles(images);
                    }}
                    rows={2}
                    placeholder={placeholder}
                    disabled={processing}
                    className={COMPOSER_TEXTAREA_CLASS}
                />
                <MentionSuggestionList mention={draft.mention} />
            </ComposerBox>
            <InputError message={errors.body} className="mt-1.5" />
            <InputError
                message={errors.mentioned_user_emails}
                className="mt-1.5"
            />
        </form>
    );
}
