import { useHttp } from '@inertiajs/react';
import { useRef } from 'react';
import { toast } from 'sonner';
import { storeContainerChat } from '@/actions/App/Http/Controllers/Web/ConversationController';

type TStartChatData = App.Actions.Conversation.Data.StartChatData;
type TConversationData = App.Actions.Conversation.Data.ConversationData;

export interface IStartTaskAgentChat {
    agentPublicId: string;
    /** The first message, which starts the agent; null for an empty chat. */
    body: string | null;
    taskPublicIds: string[];
    /** Toasts why it was refused too, for a start with nowhere to show `error`. */
    toastRefusal?: boolean;
}

export interface IUseTaskAgentChatStartReturn {
    processing: boolean;
    /** Why the last start was refused, such as a hidden task or too many. */
    error: string | undefined;
    start(chat: IStartTaskAgentChat): Promise<TConversationData | null>;
}

/**
 * Starts a chat with an agent in a container (a project, sprint or list),
 * about the given tasks. Resolves with the new chat, or null when it was
 * refused (the reason is then in `error`), failed (a toast says so), or
 * another start is still going, so a second Enter doesn't start two chats.
 */
export function useTaskAgentChatStart(
    containerPublicId: string,
): IUseTaskAgentChatStartReturn {
    const http = useHttp<TStartChatData, TConversationData>({
        agent_public_id: '',
        title: null,
        body: null,
        task_public_ids: [],
        container_public_id: null,
    });
    const errors = http.errors as Record<string, string | undefined>;
    const errorKey = Object.keys(errors).find((name) => errors[name]);
    const isStartingRef = useRef(false);

    const start = async ({
        agentPublicId,
        body,
        taskPublicIds,
        toastRefusal = false,
    }: IStartTaskAgentChat): Promise<TConversationData | null> => {
        if (isStartingRef.current) {
            return null;
        }

        isStartingRef.current = true;
        http.clearErrors();
        http.transform((data) => ({
            ...data,
            agent_public_id: agentPublicId,
            body,
            task_public_ids: taskPublicIds,
        }));
        let wasRefused = false;

        try {
            return await http.post(storeContainerChat.url(containerPublicId), {
                onError: (refusal) => {
                    wasRefused = true;

                    if (toastRefusal) {
                        toast.error(
                            Object.values(refusal).find(Boolean) ??
                                'Could not start the chat.',
                        );
                    }
                },
            });
        } catch {
            if (!wasRefused) {
                toast.error('Could not start the chat. Try again.');
            }

            return null;
        } finally {
            isStartingRef.current = false;
        }
    };

    return {
        processing: http.processing,
        error: errorKey ? errors[errorKey] : undefined,
        start,
    };
}
