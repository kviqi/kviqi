import { useState } from 'react';
import type { ReactNode } from 'react';
import { DeleteMessageDialog } from '@/components/inbox/message-actions/delete-message-dialog';
import { MessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import type {
    IMessageActionsContext,
    IMessageMenuAnchor,
} from '@/components/inbox/message-actions/message-actions-context';
import { MessageContextMenu } from '@/components/inbox/message-actions/message-context-menu';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { MessageTaskDialog } from '@/components/inbox/message-actions/message-task-dialog';
import { MessageTodoDialog } from '@/components/inbox/message-actions/message-todo-dialog';
import { copyWithToast } from '@/hooks/use-clipboard';
import type { TConversationMessageData } from '@/lib/conversation-helpers';
import type { TTodoRemindChoice } from '@/lib/message-reminders';
import {
    createTaskFromMessage,
    createTodoFromMessage,
    deleteMessage,
    editMessage,
    messageLink,
    reactToMessage,
} from '@/lib/message-requests';

export interface IMessageActionsProviderProps {
    message: TConversationMessageData;
    children: ReactNode;
}

/**
 * Gives one message's hover bar, reactions and menu its actions, and holds
 * the edit state and the menu and dialogs they open. Those mount only while
 * open, so a long conversation stays light.
 */
export function MessageActionsProvider({
    message,
    children,
}: IMessageActionsProviderProps) {
    const { viewerName } = useMessageListContext();
    const [isEditing, setIsEditing] = useState(false);
    const [menuAnchor, setMenuAnchor] = useState<IMessageMenuAnchor | null>(
        null,
    );
    const [todoRemind, setTodoRemind] = useState<TTodoRemindChoice | null>(
        null,
    );
    const [isMakingTask, setIsMakingTask] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const context: IMessageActionsContext = {
        message,
        react: (emoji) => reactToMessage(message, emoji, viewerName),
        remindAt: (date) =>
            createTodoFromMessage(message, {
                title: null,
                description: null,
                remind_at: date.toISOString(),
            }),
        createTodo: (data, callbacks) =>
            createTodoFromMessage(message, data, callbacks),
        createTask: (data, callbacks) =>
            createTaskFromMessage(message, data, callbacks),
        edit: (body, callbacks) => editMessage(message, body, callbacks),
        remove: (callbacks) => deleteMessage(message, callbacks),
        copyText: () => void copyWithToast(message.body, 'Text'),
        copyLink: () => void copyWithToast(messageLink(message), 'Link'),
        isEditing: isEditing && message.can_edit,
        startEdit: () => setIsEditing(true),
        stopEdit: () => setIsEditing(false),
        isMenuOpen: menuAnchor !== null,
        openMenu: setMenuAnchor,
        openTodoDialog: setTodoRemind,
        openTaskDialog: () => setIsMakingTask(true),
        askDelete: () => setIsDeleting(true),
    };

    return (
        <MessageActionsContext.Provider value={context}>
            {children}
            {menuAnchor !== null ? (
                <MessageContextMenu
                    anchor={menuAnchor}
                    onClose={() => setMenuAnchor(null)}
                />
            ) : null}
            {todoRemind !== null ? (
                <MessageTodoDialog
                    initialRemind={todoRemind}
                    onClose={() => setTodoRemind(null)}
                />
            ) : null}
            {isMakingTask ? (
                <MessageTaskDialog onClose={() => setIsMakingTask(false)} />
            ) : null}
            {isDeleting ? (
                <DeleteMessageDialog onClose={() => setIsDeleting(false)} />
            ) : null}
        </MessageActionsContext.Provider>
    );
}
