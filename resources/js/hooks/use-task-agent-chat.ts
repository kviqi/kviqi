import { router, usePage } from '@inertiajs/react';
import type {
    TConversationData,
    TConversationMessageData,
} from '@/lib/conversation-helpers';
import { tasks as containerTasks } from '@/routes/containers';

type TTaskSummaryData = App.Actions.Task.Data.TaskSummaryData;

/** The thread's own props, which a reply in the chat and its polling reload. */
export const CHAT_THREAD_PROPS = ['conversation', 'messages'];

/**
 * The panel's agents with their chats here (`agent_chats`) and the dot on its
 * toggle, which change as chats start and get read.
 */
export const CHAT_PANEL_PROPS = ['agent_chats', 'chat_unread_count'];

/** The open chat's props, which closing it drops. */
const OPEN_CHAT_PROPS = [...CHAT_THREAD_PROPS, 'attached_tasks'];

/** The props a `?chat=` visit loads: the chat's, and what its thread needs. */
const CHAT_PROPS = [
    ...OPEN_CHAT_PROPS,
    ...CHAT_PANEL_PROPS,
    'agents',
    'quick_reactions',
];

interface IChatPageProps {
    conversation?: TConversationData;
    messages?: TConversationMessageData[];
    /** The tasks the open chat is about that you can see, from `?chat=`. */
    attached_tasks?: TTaskSummaryData[];
    [key: string]: unknown;
}

export interface IOpenTaskAgentChat {
    conversation: TConversationData;
    messages: TConversationMessageData[];
    /** The tasks it is about that you can see. */
    attachedTasks: TTaskSummaryData[];
}

export interface IOpenTaskAgentChatOptions {
    /** Replaces the history entry, for a chat the panel opens by itself. */
    replace?: boolean;
    /** Another visit interrupted the opening, so the chat did not open. */
    onCancel?(): void;
}

export interface IUseTaskAgentChatReturn {
    /** The chat open beside the list, from `?chat=`, if any. */
    chat: IOpenTaskAgentChat | null;
    open(
        conversationPublicId: string,
        options?: IOpenTaskAgentChatOptions,
    ): void;
    /**
     * Closes any open chat and puts the agent on the URL (`?agent=`), for
     * its empty state, so going back and forward returns to it.
     */
    showAgent(agentPublicId: string): void;
    close(): void;
}

/**
 * The chat with an agent that opens beside a task list. Opening puts
 * `?chat=` on the URL and loads only the chat's props, keeping the list and
 * its selection; closing takes it off again without a request. An agent you
 * have no chat with yet is on the URL as `?agent=` instead.
 */
export function useTaskAgentChat(
    containerPublicId: string,
): IUseTaskAgentChatReturn {
    const { conversation, messages, attached_tasks } =
        usePage<IChatPageProps>().props;

    const open = (
        conversationPublicId: string,
        { replace = false, onCancel }: IOpenTaskAgentChatOptions = {},
    ): void => {
        router.visit(
            containerTasks.url(containerPublicId, {
                mergeQuery: { chat: conversationPublicId, agent: null },
            }),
            {
                only: CHAT_PROPS,
                preserveState: true,
                preserveScroll: true,
                replace,
                onCancel,
            },
        );
    };

    const leaveChat = (agentPublicId: string | null): void => {
        router.push({
            url: containerTasks.url(containerPublicId, {
                mergeQuery: { chat: null, agent: agentPublicId },
            }),
            props: (current) =>
                Object.fromEntries(
                    Object.entries(current).filter(
                        ([name]) => !OPEN_CHAT_PROPS.includes(name),
                    ),
                ) as typeof current,
            preserveState: true,
            preserveScroll: true,
        });
    };

    const chat =
        conversation && messages
            ? { conversation, messages, attachedTasks: attached_tasks ?? [] }
            : null;

    return {
        chat,
        open,
        showAgent: (agentPublicId) => leaveChat(agentPublicId),
        close: () => leaveChat(null),
    };
}
