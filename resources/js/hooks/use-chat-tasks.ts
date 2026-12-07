import { router, useHttp } from '@inertiajs/react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { toast } from 'sonner';
import { updateTasks } from '@/actions/App/Http/Controllers/Web/ConversationController';
import type { ITaskChip } from '@/components/containers/task-ask-agent-chips';

type TUpdateChatTasksData = App.Actions.Conversation.Data.UpdateChatTasksData;
type TTaskSummaryData = App.Actions.Task.Data.TaskSummaryData;

/** The most tasks a chat can be about; `StartTasksChatData::MAX_TASKS`. */
export const MAX_CHAT_TASKS = 50;

/** How long selecting waits for more, to add a batch at once. */
const SELECTION_BATCH_MS = 400;

const LIMIT_ERROR = `A chat can be about up to ${MAX_CHAT_TASKS} tasks; the rest were left out.`;

/** The draft's key for errors, before the chat exists. */
const DRAFT_KEY = 'draft';

interface IChatTasksError {
    /** The chat it is about, or `DRAFT_KEY`. */
    key: string;
    message: string;
}

/** The open chat, as much of it as its tasks need. */
export interface IChatWithTasks {
    conversation: { public_id: string };
    /** Its tasks as the page has them (`attached_tasks`). */
    attachedTasks: ITaskChip[];
}

export interface IUseChatTasksOptions {
    /** The open chat, or null before it exists (tasks are then held here). */
    chat: IChatWithTasks | null;
    /** False while the chat the tasks should go to is still opening. */
    isReady?: boolean;
}

export interface IUseChatTasksReturn {
    /** The open chat's tasks, or the ones held for the chat not started yet. */
    tasks: ITaskChip[];
    /** Why the last change was refused, such as a hidden task or too many. */
    error: string | undefined;
    isSaving: boolean;
    /** Adds tasks a moment later, together with others selected meanwhile. */
    queue(tasks: ITaskChip[]): void;
    add(task: ITaskChip): void;
    remove(taskPublicId: string): void;
    /** Takes every task off; resolves false when that failed. */
    removeAll(): Promise<boolean>;
    clearDrafts(): void;
}

/**
 * The tasks a chat is about, for the task list's chat panel and the Ask
 * tab. In an open chat a change is saved
 * at once (in order, one request at a time) and the chips show what the server
 * has then; before the chat exists they are held here and go with its first
 * message. Never more than `MAX_CHAT_TASKS`.
 */
export function useChatTasks({
    chat,
    isReady = true,
}: IUseChatTasksOptions): IUseChatTasksReturn {
    const http = useHttp<TUpdateChatTasksData, TTaskSummaryData[]>({
        add: [],
        remove: [],
    });
    const [drafts, setDrafts] = useState<ITaskChip[]>([]);
    const [error, setError] = useState<IChatTasksError | null>(null);
    const [queuedCount, setQueuedCount] = useState(0);
    const queuedRef = useRef(new Map<string, ITaskChip>());
    const requestsRef = useRef<Promise<unknown>>(Promise.resolve());
    const chatIdRef = useRef<string | null>(null);
    const chatId = chat?.conversation.public_id ?? null;
    const key = chatId ?? DRAFT_KEY;

    useEffect(() => {
        chatIdRef.current = chatId;
    }, [chatId]);

    const save = (
        conversationPublicId: string,
        change: TUpdateChatTasksData,
    ): Promise<boolean> => {
        const request = requestsRef.current.then(async () => {
            http.transform(() => change);
            let wasRefused = false;

            try {
                const tasks = await http.patch(
                    updateTasks.url(conversationPublicId),
                    {
                        onError: (errors) => {
                            wasRefused = true;
                            setError({
                                key: conversationPublicId,
                                message: Object.values(errors)[0] ?? '',
                            });
                        },
                    },
                );

                if (chatIdRef.current === conversationPublicId) {
                    router.replaceProp('attached_tasks', tasks);
                }

                return true;
            } catch {
                if (!wasRefused) {
                    toast.error('Could not change what the chat is about');
                }

                return false;
            }
        });
        requestsRef.current = request;

        return request;
    };

    const addTasks = (tasks: ITaskChip[]): void => {
        const current = chat ? chat.attachedTasks : drafts;
        const currentIds = new Set(current.map((task) => task.public_id));
        const fresh = tasks.filter((task) => !currentIds.has(task.public_id));
        const fitting = fresh.slice(
            0,
            Math.max(MAX_CHAT_TASKS - current.length, 0),
        );
        setError(
            fitting.length < fresh.length
                ? { key, message: LIMIT_ERROR }
                : null,
        );

        if (fitting.length === 0) {
            return;
        }

        if (chat) {
            void save(chat.conversation.public_id, {
                add: fitting.map((task) => task.public_id),
                remove: [],
            });
        } else {
            setDrafts([...drafts, ...fitting]);
        }
    };

    const addQueued = useEffectEvent((): void => {
        const queued = [...queuedRef.current.values()];
        queuedRef.current.clear();

        if (queued.length > 0) {
            addTasks(queued);
        }
    });

    useEffect(() => {
        if (queuedCount === 0 || !isReady) {
            return;
        }

        const timeoutId = window.setTimeout(
            () => addQueued(),
            SELECTION_BATCH_MS,
        );

        return () => window.clearTimeout(timeoutId);
    }, [queuedCount, isReady, chatId]);

    const queue = (tasks: ITaskChip[]): void => {
        tasks.forEach((task) => queuedRef.current.set(task.public_id, task));
        setQueuedCount((count) => count + 1);
    };

    const remove = (taskPublicId: string): void => {
        setError(null);

        if (chat) {
            void save(chat.conversation.public_id, {
                add: [],
                remove: [taskPublicId],
            });
        } else {
            setDrafts(drafts.filter((task) => task.public_id !== taskPublicId));
        }
    };

    const removeAll = async (): Promise<boolean> => {
        setError(null);

        if (!chat) {
            setDrafts([]);

            return true;
        }

        if (chat.attachedTasks.length === 0) {
            return true;
        }

        return save(chat.conversation.public_id, {
            add: [],
            remove: chat.attachedTasks.map((task) => task.public_id),
        });
    };

    return {
        tasks: chat ? chat.attachedTasks : drafts,
        error: error?.key === key ? error.message : undefined,
        isSaving: http.processing,
        queue,
        add: (task) => addTasks([task]),
        remove,
        removeAll,
        clearDrafts: () => setDrafts([]),
    };
}
