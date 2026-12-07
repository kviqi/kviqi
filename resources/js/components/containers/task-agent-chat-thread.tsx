import type { FormEvent, ReactNode } from 'react';
import { ConversationThreadBody } from '@/components/inbox/conversation-thread-body';
import {
    CHAT_PANEL_PROPS,
    CHAT_THREAD_PROPS,
} from '@/hooks/use-task-agent-chat';
import type { IOpenTaskAgentChat } from '@/hooks/use-task-agent-chat';
import { CLEAR_CHAT_COMMAND } from '@/hooks/use-task-agent-chat-panel';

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
    /** What the chat is about, shown just above the reply box. */
    context: ReactNode;
    footer: ReactNode;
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
 * The open chat in the panel: its messages, the tasks it is about just above
 * the reply box, and the reply box, as in Chat.
 */
export function TaskAgentChatThread({
    chat,
    context,
    footer,
    onClear,
}: ITaskAgentChatThreadProps) {
    return (
        <div
            onSubmitCapture={(event) => interceptClear(event, onClear)}
            className="flex min-h-0 flex-1 flex-col"
        >
            <ConversationThreadBody
                conversation={chat.conversation}
                messages={chat.messages}
                pollProps={PANEL_THREAD_PROPS}
                replyVisitOptions={REPLY_VISIT_OPTIONS}
                beforeReply={<div className="shrink-0">{context}</div>}
                replyFooter={footer}
            />
        </div>
    );
}
