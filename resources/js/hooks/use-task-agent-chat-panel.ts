import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { useChatTasks } from '@/hooks/use-chat-tasks';
import type { IUseChatTasksReturn } from '@/hooks/use-chat-tasks';
import { useLazyPageProp } from '@/hooks/use-lazy-page-prop';
import type {
    IOpenTaskAgentChat,
    IUseTaskAgentChatReturn,
} from '@/hooks/use-task-agent-chat';
import { useTaskAgentChatAutoOpen } from '@/hooks/use-task-agent-chat-auto-open';
import { useTaskAgentChatLastAgent } from '@/hooks/use-task-agent-chat-last-agent';
import { useTaskAgentChatSelectionSync } from '@/hooks/use-task-agent-chat-selection-sync';
import { useTaskAgentChatStart } from '@/hooks/use-task-agent-chat-start';
import { conversationAgent } from '@/lib/conversation-helpers';

type TContainerAgentChatData =
    App.Actions.Conversation.Data.ContainerAgentChatData;

/** The command that, typed alone in the panel's message box, starts over. */
export const CLEAR_CHAT_COMMAND = '/clear';

export interface IUseTaskAgentChatPanelReturn {
    /** Every agent you can use, with your chats with it here; undefined while loading. */
    agentChats: TContainerAgentChatData[] | undefined;
    /** The agent the panel is on, or null while loading or with no agents. */
    agentChat: TContainerAgentChatData | null;
    /** The agent has a chat here that is still opening. */
    isOpeningChat: boolean;
    /** Only the person who started a chat changes what it is about. */
    canChangeTasks: boolean;
    tasks: IUseChatTasksReturn;
    isStarting: boolean;
    startError: string | undefined;
    selectAgent(agentPublicId: string): void;
    /** "New chat" and `/clear`: an empty chat with no tasks. */
    startOver(): Promise<void>;
    /** Starts the agent's chat with its first message; true once it opens. */
    sendFirstMessage(body: string): Promise<boolean>;
}

/** The agent whose chat here changed last, if any has a chat here. */
function latestAgentChat(
    agentChats: TContainerAgentChatData[],
): TContainerAgentChatData | undefined {
    return agentChats.reduce<TContainerAgentChatData | undefined>(
        (latest, item) =>
            item.last_activity_at !== null &&
            (latest?.last_activity_at == null ||
                Date.parse(item.last_activity_at) >
                    Date.parse(latest.last_activity_at))
                ? item
                : latest,
        undefined,
    );
}

/**
 * The agent `?chat=` is with, else the one on `?agent=`, else the one last
 * used here, else the one whose chat here changed last, else the first.
 */
function pickAgentChat(
    agentChats: TContainerAgentChatData[] | undefined,
    preferredAgentPublicId: string | null,
): TContainerAgentChatData | null {
    if (!agentChats) {
        return null;
    }

    return (
        agentChats.find(
            (item) => item.agent.public_id === preferredAgentPublicId,
        ) ??
        latestAgentChat(agentChats) ??
        agentChats[0] ??
        null
    );
}

/**
 * What the agent chat panel beside a task list does: which agent it is on
 * (remembered per container), opening that agent's latest chat here, the
 * tasks the chat is about (tasks selected in the list join it), and starting
 * a chat with the first message, with "New chat" or with `/clear`.
 */
export function useTaskAgentChatPanel(
    containerPublicId: string,
    { chat, open: openChat, showAgent }: IUseTaskAgentChatReturn,
): IUseTaskAgentChatPanelReturn {
    const { url } = usePage();
    const { value: agentChats, load } =
        useLazyPageProp<TContainerAgentChatData[]>('agent_chats');
    const { lastAgentPublicId, rememberAgent } =
        useTaskAgentChatLastAgent(containerPublicId);
    const starter = useTaskAgentChatStart(containerPublicId);
    const chatAgentPublicId = chat
        ? (conversationAgent(chat.conversation)?.agent_public_id ?? null)
        : null;
    const urlAgentPublicId = new URLSearchParams(url.split('?')[1] ?? '').get(
        'agent',
    );
    const agentChat = pickAgentChat(
        agentChats,
        chatAgentPublicId ?? urlAgentPublicId ?? lastAgentPublicId,
    );
    const activeChatPublicId =
        chat === null ? (agentChat?.conversation_public_id ?? null) : null;
    const canChangeTasks = canChangeChatTasks(chat);
    const tasks = useChatTasks({
        chat,
        isReady: agentChats !== undefined && activeChatPublicId === null,
    });

    useEffect(() => load(), [load]);

    useEffect(() => {
        if (chatAgentPublicId !== null) {
            rememberAgent(chatAgentPublicId);
        }
    }, [chatAgentPublicId, rememberAgent]);

    useTaskAgentChatAutoOpen(activeChatPublicId, openChat);

    useTaskAgentChatSelectionSync((selected) => {
        if (canChangeTasks) {
            tasks.queue(
                selected.map((task) => ({
                    public_id: task.public_id,
                    title: task.title,
                    status: task.viewed_status,
                })),
            );
        }
    });

    const selectAgent = (agentPublicId: string): void => {
        rememberAgent(agentPublicId);

        if (agentPublicId === chatAgentPublicId) {
            return;
        }

        const picked = agentChats?.find(
            (item) => item.agent.public_id === agentPublicId,
        );

        if (picked?.conversation_public_id) {
            openChat(picked.conversation_public_id);
        } else if (chat || agentPublicId !== urlAgentPublicId) {
            showAgent(agentPublicId);
        }
    };

    const startOver = async (): Promise<void> => {
        const agentPublicId = chatAgentPublicId ?? agentChat?.agent.public_id;

        if (!chat || chat.messages.length === 0 || !agentPublicId) {
            await tasks.removeAll();

            return;
        }

        const conversation = await starter.start({
            agentPublicId,
            body: null,
            taskPublicIds: [],
            toastRefusal: true,
        });

        if (conversation) {
            openChat(conversation.public_id);
        }
    };

    const sendFirstMessage = async (body: string): Promise<boolean> => {
        if (!agentChat) {
            return false;
        }

        const conversation = await starter.start({
            agentPublicId: agentChat.agent.public_id,
            body,
            taskPublicIds: tasks.tasks.map((task) => task.public_id),
        });

        if (!conversation) {
            return false;
        }

        tasks.clearDrafts();
        openChat(conversation.public_id, { replace: true });

        return true;
    };

    return {
        agentChats,
        agentChat,
        isOpeningChat: activeChatPublicId !== null,
        canChangeTasks,
        tasks,
        isStarting: starter.processing,
        startError: starter.error,
        selectAgent,
        startOver,
        sendFirstMessage,
    };
}

/** A chat you started, or the one not started yet; not someone else's. */
function canChangeChatTasks(chat: IOpenTaskAgentChat | null): boolean {
    return (
        chat === null ||
        (chat.conversation.kind === 'chat' &&
            chat.conversation.viewer_is_creator)
    );
}
