import type { KeyboardEvent, ReactNode, RefObject } from 'react';
import {
    COMPACT_COMPOSER_TEXTAREA_CLASS,
    CompactComposerBox,
} from '@/components/inbox/compact-composer-box';
import InputError from '@/components/input-error';
import { isPlainEnter } from '@/lib/composer-keys';

/** The text box's id, which the panel focuses when asked to. */
export const ASK_AGENT_BODY_ID = 'task-ask-agent-body';

export interface ITaskAskAgentComposerProps {
    agentName: string;
    /** What the chat will be about, at the top of the box. */
    context: ReactNode;
    textareaRef: RefObject<HTMLTextAreaElement | null>;
    body: string;
    onBodyChange(body: string): void;
    processing: boolean;
    /** False while no agent is picked. */
    canSend: boolean;
    error?: string;
}

function sendOnEnter(event: KeyboardEvent<HTMLTextAreaElement>): void {
    if (isPlainEnter(event)) {
        event.preventDefault();
        event.currentTarget.form?.requestSubmit();
    }
}

/**
 * The first message to an agent: what it is about, the text and its send
 * button (Enter sends, as in a chat's reply box). It goes in a form, which
 * sends it.
 */
export function TaskAskAgentComposer({
    agentName,
    context,
    textareaRef,
    body,
    onBodyChange,
    processing,
    canSend,
    error,
}: ITaskAskAgentComposerProps) {
    const label = `Message ${agentName}`;

    return (
        <>
            <CompactComposerBox
                context={context}
                processing={processing}
                canSend={canSend && body.trim() !== ''}
            >
                <textarea
                    ref={textareaRef}
                    id={ASK_AGENT_BODY_ID}
                    value={body}
                    onChange={(event) => onBodyChange(event.target.value)}
                    onKeyDown={sendOnEnter}
                    readOnly={processing}
                    aria-label={label}
                    aria-invalid={error ? true : undefined}
                    placeholder={label}
                    rows={2}
                    className={COMPACT_COMPOSER_TEXTAREA_CLASS}
                />
            </CompactComposerBox>
            <InputError message={error} className="mt-1" />
        </>
    );
}
