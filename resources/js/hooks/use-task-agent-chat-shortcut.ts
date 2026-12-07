import { useEffect, useEffectEvent } from 'react';

/** The key that, with Ctrl or Cmd, opens and closes the chat panel. */
export const TASK_AGENT_CHAT_SHORTCUT_KEY = 'j';

/**
 * Ctrl+J (Cmd+J on a Mac) anywhere on the page calls `onToggle`, to open or
 * close the agent chat panel. Ctrl+B is the sidebar's.
 */
export function useTaskAgentChatShortcut(onToggle: () => void): void {
    const handleToggle = useEffectEvent(onToggle);

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent): void => {
            if (
                event.key.toLowerCase() === TASK_AGENT_CHAT_SHORTCUT_KEY &&
                (event.metaKey || event.ctrlKey) &&
                !event.altKey &&
                !event.shiftKey &&
                !event.defaultPrevented
            ) {
                event.preventDefault();
                handleToggle();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, []);
}
