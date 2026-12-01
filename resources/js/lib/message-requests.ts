import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import type { TConversationMessageData } from '@/lib/conversation-helpers';
import { toggleReactionIn } from '@/lib/message-reactions';
import { formatReminder } from '@/lib/message-reminders';
import { show as showConversation } from '@/routes/inbox';
import {
    destroy as destroyMessage,
    update as updateMessage,
} from '@/routes/inbox/messages';
import { store as storeReaction } from '@/routes/inbox/messages/reactions';
import { store as storeMessageTask } from '@/routes/inbox/messages/task';
import { store as storeMessageTodo } from '@/routes/inbox/messages/todo';

export type TCreateTodoFromMessageData =
    App.Actions.Todo.Data.CreateTodoFromMessageData;
export type TCreateTaskData = App.Actions.Task.Data.CreateTaskData;

/** What a caller hears back from a message request. */
export interface IMessageRequestCallbacks {
    onSuccess?(): void;
    onError?(errors: Record<string, string>): void;
    onFinish?(): void;
}

function routeArgs(message: TConversationMessageData) {
    return {
        conversation: message.conversation_public_id,
        message: message.public_id,
    };
}

/** A link that opens the conversation scrolled to this message. */
export function messageLink(message: TConversationMessageData): string {
    return `${window.location.origin}${showConversation.url(
        message.conversation_public_id,
        { query: { message: message.public_id } },
    )}`;
}

/**
 * Adds or takes away the viewer's reaction, shown straight away. Only the
 * messages and the quick reactions, which reacting reorders, reload.
 */
export function reactToMessage(
    message: TConversationMessageData,
    emoji: string,
    viewerName: string,
): void {
    router.post(
        storeReaction.url(routeArgs(message)),
        { emoji },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['messages', 'quick_reactions'],
            optimistic: (current) => ({
                messages: toggleReactionIn(
                    current.messages as TConversationMessageData[],
                    message.public_id,
                    emoji,
                    viewerName,
                ),
            }),
            onError: () => toast.error('Your reaction was not saved'),
            onHttpException: () => {
                toast.error('Your reaction was not saved');
            },
        },
    );
}

/** The server's reason a todo was not added, or a general one. */
function todoErrorMessage(errors: Record<string, string>): string {
    return (
        errors.message ?? Object.values(errors)[0] ?? 'The todo was not added'
    );
}

/** Makes a todo or reminder from the message. A blank title gets the server's default. */
export function createTodoFromMessage(
    message: TConversationMessageData,
    data: TCreateTodoFromMessageData,
    callbacks?: IMessageRequestCallbacks,
): void {
    router.post(
        storeMessageTodo.url(routeArgs(message)),
        { ...data },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['next_todo'],
            onSuccess: () => {
                toast.success(
                    data.remind_at
                        ? `Added to your todos. Reminder ${formatReminder(new Date(data.remind_at))}`
                        : 'Added to your todos',
                );
                callbacks?.onSuccess?.();
            },
            onError: (errors) => {
                toast.error(todoErrorMessage(errors));
                callbacks?.onError?.(errors);
            },
            onFinish: () => callbacks?.onFinish?.(),
        },
    );
}

/**
 * Makes a task from the message, linked back to it. The server toasts a link
 * to the new task; "Tasks from this chat" reloads.
 */
export function createTaskFromMessage(
    message: TConversationMessageData,
    data: TCreateTaskData,
    callbacks?: IMessageRequestCallbacks,
): void {
    router.post(
        storeMessageTask.url(routeArgs(message)),
        { ...data },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['conversation_tasks'],
            onSuccess: () => callbacks?.onSuccess?.(),
            onError: (errors) => {
                toast.error(errors.message ?? 'The task was not created');
                callbacks?.onError?.(errors);
            },
            onFinish: () => callbacks?.onFinish?.(),
        },
    );
}

/** Saves a new text for your own message. */
export function editMessage(
    message: TConversationMessageData,
    body: string,
    callbacks?: IMessageRequestCallbacks,
): void {
    router.patch(
        updateMessage.url(routeArgs(message)),
        { body },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['messages', 'conversations'],
            onSuccess: () => callbacks?.onSuccess?.(),
            onError: (errors) => {
                toast.error('Your edit was not saved');
                callbacks?.onError?.(errors);
            },
            onFinish: () => callbacks?.onFinish?.(),
        },
    );
}

/** Deletes your own message with its reactions. */
export function deleteMessage(
    message: TConversationMessageData,
    callbacks?: IMessageRequestCallbacks,
): void {
    router.delete(destroyMessage.url(routeArgs(message)), {
        preserveScroll: true,
        preserveState: true,
        only: ['messages', 'conversation', 'conversations'],
        onSuccess: () => {
            toast.success('Message deleted');
            callbacks?.onSuccess?.();
        },
        onError: (errors) => {
            toast.error('The message was not deleted');
            callbacks?.onError?.(errors);
        },
        onFinish: () => callbacks?.onFinish?.(),
    });
}
