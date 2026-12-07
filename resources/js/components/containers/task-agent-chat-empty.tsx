import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { TaskAskAgentComposer } from '@/components/containers/task-ask-agent-composer';
import { CLEAR_CHAT_COMMAND } from '@/hooks/use-task-agent-chat-panel';

export interface ITaskAgentChatEmptyProps {
    agentName: string;
    /** What the chat will be about, above the message box. */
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
 * The panel before you have a chat with this agent here: what it can do,
 * the tasks it will be about, and the first message, which starts the chat.
 */
export function TaskAgentChatEmpty({
    agentName,
    context,
    processing,
    canSend,
    error,
    onSend,
    onClear,
}: ITaskAgentChatEmptyProps) {
    const [body, setBody] = useState('');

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
            <div className="flex flex-1 flex-col items-center justify-center gap-1 px-6 py-8 text-center">
                <p className="text-[15px] font-semibold">
                    Chat with {agentName}
                </p>
                <p className="max-w-[300px] text-[13px] text-muted-foreground">
                    Ask about the tasks here, or select some to talk about them.
                    Anything it wants to change comes to you first.
                </p>
            </div>
            {context}
            <form
                onSubmit={(event) => void handleSubmit(event)}
                className="shrink-0 px-3 pt-1 pb-[calc(0.75rem+env(safe-area-inset-bottom))] sm:px-5"
            >
                <TaskAskAgentComposer
                    agentName={agentName}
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
