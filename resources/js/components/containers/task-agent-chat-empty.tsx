import { useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { TaskAgentChatIntro } from '@/components/containers/task-agent-chat-intro';
import { TaskAskAgentComposer } from '@/components/containers/task-ask-agent-composer';
import type { TContainerData } from '@/components/containers/types';
import { COMPACT_COMPOSER_FORM_CLASS } from '@/components/inbox/compact-composer-box';
import { CLEAR_CHAT_COMMAND } from '@/hooks/use-task-agent-chat-panel';

export interface ITaskAgentChatEmptyProps {
    agentName: string;
    /** How many tasks the chat will be about; none means the whole container. */
    taskCount: number;
    containerType: TContainerData['type'];
    /** Those tasks, at the top of the message box. */
    context: ReactNode;
    processing: boolean;
    canSend: boolean;
    /** Why the chat could not start, such as too many tasks. */
    error?: string;
    /** Starts the chat; resolves true once it has. */
    onSend(body: string): Promise<boolean>;
    /** `/clear`: takes the held tasks off. */
    onClear(): void;
}

/**
 * The panel before you have a chat with this agent here: what it will work
 * from, starter questions, and the first message, which starts the chat.
 */
export function TaskAgentChatEmpty({
    agentName,
    taskCount,
    containerType,
    context,
    processing,
    canSend,
    error,
    onSend,
    onClear,
}: ITaskAgentChatEmptyProps) {
    const [body, setBody] = useState('');
    const textareaRef = useRef<HTMLTextAreaElement>(null);

    const pickStarter = (prompt: string): void => {
        setBody(prompt);
        textareaRef.current?.focus();
    };

    const handleSubmit = async (event: FormEvent): Promise<void> => {
        event.preventDefault();

        // Enter submits even while the send button is disabled.
        if (processing) {
            return;
        }

        const message = body.trim();

        if (message === CLEAR_CHAT_COMMAND) {
            setBody('');
            onClear();

            return;
        }

        if (message !== '' && (await onSend(message))) {
            setBody('');
        }
    };

    return (
        <div className="flex min-h-0 flex-1 flex-col">
            <TaskAgentChatIntro
                agentName={agentName}
                taskCount={taskCount}
                containerType={containerType}
                disabled={processing}
                onPickStarter={pickStarter}
            />
            <form
                onSubmit={(event) => void handleSubmit(event)}
                className={COMPACT_COMPOSER_FORM_CLASS}
            >
                <TaskAskAgentComposer
                    agentName={agentName}
                    context={context}
                    textareaRef={textareaRef}
                    body={body}
                    onBodyChange={setBody}
                    processing={processing}
                    canSend={canSend}
                    error={error}
                />
            </form>
        </div>
    );
}
