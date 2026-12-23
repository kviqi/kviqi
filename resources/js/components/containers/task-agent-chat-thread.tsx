import { useRef } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { TaskAgentChatIntro } from '@/components/containers/task-agent-chat-intro';
import type { TContainerData } from '@/components/containers/types';
import { ConversationThreadBody } from '@/components/inbox/conversation-thread-body';
import {
    CHAT_PANEL_PROPS,
    CHAT_THREAD_PROPS,
} from '@/hooks/use-task-agent-chat';
import type { IOpenTaskAgentChat } from '@/hooks/use-task-agent-chat';
import { findChatMessageBox } from '@/hooks/use-task-agent-chat-focus';
import { CLEAR_CHAT_COMMAND } from '@/hooks/use-task-agent-chat-panel';
import { writeIntoTextarea } from '@/lib/mention-at-cursor';

/**
 * What a reply and polling reload: the thread, its tasks, and the panel's
 * agents and unread dot, which a reply or the agent's answer changes.
 */
const PANEL_THREAD_PROPS = [
    ...CHAT_THREAD_PROPS,
    'attached_tasks',
    ...CHAT_PANEL_PROPS,
];

/** A reply reloads only those, so the list keeps its selection. */
const REPLY_VISIT_OPTIONS = {
    preserveState: true,
    only: PANEL_THREAD_PROPS,
};

export interface ITaskAgentChatThreadProps {
    chat: IOpenTaskAgentChat;
    agentName: string;
    /** How many tasks the chat is about; none means the whole container. */
    taskCount: number;
    containerType: TContainerData['type'];
    /** What the chat is about, shown at the top of the reply box. */
    context: ReactNode;
    /** `/clear` sent alone: start over instead of posting it. */
    onClear(): void;
}

/**
 * Takes `/clear`, sent alone from the reply box, before the reply form
 * posts it: it empties the box and calls `onClear` instead.
 */
function interceptClear(
    event: FormEvent<HTMLDivElement>,
    onClear: () => void,
): void {
    const body =
        event.target instanceof HTMLFormElement
            ? event.target.elements.namedItem('body')
            : null;

    if (
        body instanceof HTMLTextAreaElement &&
        body.value.trim() === CLEAR_CHAT_COMMAND
    ) {
        event.preventDefault();
        event.stopPropagation();
        body.value = '';
        onClear();
    }
}

/**
 * The open chat in the panel: its messages, and the reply box with the tasks
 * it is about. An empty one with just the agent, such as after "New chat",
 * shows the starter questions.
 */
export function TaskAgentChatThread({
    chat,
    agentName,
    taskCount,
    containerType,
    context,
    onClear,
}: ITaskAgentChatThreadProps) {
    const panelRef = useRef<HTMLDivElement>(null);

    const pickStarter = (prompt: string): void => {
        const textarea = findChatMessageBox(panelRef.current);

        // Read-only while a message sends, which then empties the box.
        if (textarea && !textarea.readOnly) {
            writeIntoTextarea(textarea, {
                text: prompt,
                cursor: prompt.length,
            });
        }
    };

    return (
        <div
            ref={panelRef}
            onSubmitCapture={(event) => interceptClear(event, onClear)}
            className="flex min-h-0 flex-1 flex-col"
        >
            <ConversationThreadBody
                conversation={chat.conversation}
                messages={chat.messages}
                pollProps={PANEL_THREAD_PROPS}
                replyVisitOptions={REPLY_VISIT_OPTIONS}
                isCompact
                replyContext={context}
                emptyState={
                    chat.conversation.replies_start_agent ? (
                        <TaskAgentChatIntro
                            agentName={agentName}
                            taskCount={taskCount}
                            containerType={containerType}
                            onPickStarter={pickStarter}
                        />
                    ) : undefined
                }
            />
        </div>
    );
}
