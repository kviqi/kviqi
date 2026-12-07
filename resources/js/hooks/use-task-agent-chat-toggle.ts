import { useEffect, useState } from 'react';
import { useTaskAgentChat } from '@/hooks/use-task-agent-chat';
import type { IUseTaskAgentChatReturn } from '@/hooks/use-task-agent-chat';
import { useTaskAgentChatOpen } from '@/hooks/use-task-agent-chat-open';
import { useTaskAgentChatShortcut } from '@/hooks/use-task-agent-chat-shortcut';

export interface IUseTaskAgentChatToggleReturn {
    /** The chat open in the panel (`?chat=`), and opening and closing one. */
    agentChat: IUseTaskAgentChatReturn;
    isOpen: boolean;
    /** Opens the panel; `focus` also puts the cursor in its message box. */
    open(options?: { focus?: boolean }): void;
    /** Closes the panel, and takes its chat off the URL. */
    close(): void;
    toggle(): void;
    isFocusRequested: boolean;
    /** The message box took the cursor. */
    onFocused(): void;
}

/**
 * Whether the agent chat panel beside a task list is open: remembered in
 * this browser (see `useTaskAgentChatOpen`), and always while a chat is on
 * the URL, so a link to one opens the panel. Ctrl+J (Cmd+J) toggles it.
 */
export function useTaskAgentChatToggle(
    containerPublicId: string,
): IUseTaskAgentChatToggleReturn {
    const agentChat = useTaskAgentChat(containerPublicId);
    const { isOpen: isPanelOpen, setOpen } = useTaskAgentChatOpen();
    const [isFocusRequested, setFocusRequested] = useState(false);
    const chatPublicId = agentChat.chat?.conversation.public_id ?? null;
    const isOpen = isPanelOpen || chatPublicId !== null;

    useEffect(() => {
        // A chat opened from a link keeps the panel open after it.
        if (chatPublicId !== null) {
            setOpen(true);
        }
    }, [chatPublicId, setOpen]);

    const open = ({ focus = false }: { focus?: boolean } = {}): void => {
        setOpen(true);

        if (focus) {
            setFocusRequested(true);
        }
    };

    const close = (): void => {
        setOpen(false);
        setFocusRequested(false);

        if (chatPublicId !== null) {
            agentChat.close();
        }
    };

    const toggle = (): void => (isOpen ? close() : open({ focus: true }));

    useTaskAgentChatShortcut(toggle);

    return {
        agentChat,
        isOpen,
        open,
        close,
        toggle,
        isFocusRequested,
        onFocused: () => setFocusRequested(false),
    };
}
