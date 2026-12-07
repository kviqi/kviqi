import { ArrowUp } from 'lucide-react';
import type { KeyboardEvent } from 'react';
import { TaskAskAgentStarters } from '@/components/containers/task-ask-agent-starters';
import InputError from '@/components/input-error';
import {
    COMPOSER_TEXTAREA_CLASS,
    ComposerBox,
    ComposerSendButton,
} from '@/components/task-comments/composer-box';
import { isPlainEnter } from '@/lib/composer-keys';

/** The text box's id, which the panel focuses when asked to. */
export const ASK_AGENT_BODY_ID = 'task-ask-agent-body';

export interface ITaskAskAgentComposerProps {
    agentName: string;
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
 * The first message to an agent: the text box with its send button (Enter
 * sends, as in a chat's reply box), and starter questions that fill it. It
 * goes in a form, which sends it.
 */
export function TaskAskAgentComposer({
    agentName,
    body,
    onBodyChange,
    processing,
    canSend,
    error,
}: ITaskAskAgentComposerProps) {
    const label = `Message ${agentName}`;

    return (
        <div className="space-y-2">
            <TaskAskAgentStarters disabled={processing} onPick={onBodyChange} />
            <ComposerBox
                toolbar={
                    <ComposerSendButton
                        label="Send"
                        icon={ArrowUp}
                        processing={processing}
                        disabled={!canSend || body.trim() === ''}
                    />
                }
            >
                <textarea
                    id={ASK_AGENT_BODY_ID}
                    value={body}
                    onChange={(event) => onBodyChange(event.target.value)}
                    onKeyDown={sendOnEnter}
                    readOnly={processing}
                    aria-label={label}
                    aria-invalid={error ? true : undefined}
                    placeholder={label}
                    rows={3}
                    className={COMPOSER_TEXTAREA_CLASS}
                />
            </ComposerBox>
            <InputError message={error} />
        </div>
    );
}
