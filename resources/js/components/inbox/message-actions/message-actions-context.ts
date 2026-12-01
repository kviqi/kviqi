import { createContext, useContext } from 'react';
import type { TConversationMessageData } from '@/lib/conversation-helpers';
import type { TTodoRemindChoice } from '@/lib/message-reminders';
import type {
    IMessageRequestCallbacks,
    TCreateTaskData,
    TCreateTodoFromMessageData,
} from '@/lib/message-requests';

/** Where the message menu opens: at the pointer, or under the "More" button. */
export interface IMessageMenuAnchor {
    x: number;
    y: number;
    align: 'start' | 'end';
    /** Gets focus back when the menu closes. */
    returnFocus: HTMLElement | null;
}

/** One message, what can be done with it, and the menus and dialogs it has open. */
export interface IMessageActionsContext {
    message: TConversationMessageData;
    react(emoji: string): void;
    remindAt(date: Date): void;
    createTodo(
        data: TCreateTodoFromMessageData,
        callbacks?: IMessageRequestCallbacks,
    ): void;
    createTask(
        data: TCreateTaskData,
        callbacks?: IMessageRequestCallbacks,
    ): void;
    edit(body: string, callbacks?: IMessageRequestCallbacks): void;
    remove(callbacks?: IMessageRequestCallbacks): void;
    copyText(): void;
    copyLink(): void;
    /** Whether your own message is being edited in place. */
    isEditing: boolean;
    startEdit(): void;
    stopEdit(): void;
    /** Whether the message menu is open, so the hover bar stays while it is. */
    isMenuOpen: boolean;
    openMenu(anchor: IMessageMenuAnchor): void;
    openTodoDialog(remind: TTodoRemindChoice): void;
    openTaskDialog(): void;
    askDelete(): void;
}

export const MessageActionsContext =
    createContext<IMessageActionsContext | null>(null);

/** The actions of the message this component sits in. */
export function useMessageActionsContext(): IMessageActionsContext {
    const context = useContext(MessageActionsContext);

    if (context === null) {
        throw new Error(
            'useMessageActionsContext must be used inside MessageActionsProvider',
        );
    }

    return context;
}
