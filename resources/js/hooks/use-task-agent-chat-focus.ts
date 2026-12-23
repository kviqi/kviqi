import { useEffect, useRef } from 'react';
import type { RefObject } from 'react';
import { ASK_AGENT_BODY_ID } from '@/components/containers/task-ask-agent-composer';

/** The panel's message box: a chat's reply box, or the first message's. */
const MESSAGE_BOX_SELECTOR = `#conversation-reply, #${ASK_AGENT_BODY_ID}`;

/** The panel's message box, once it is there. */
export function findChatMessageBox(
    panel: HTMLElement | null,
): HTMLTextAreaElement | null {
    return (
        panel?.querySelector<HTMLTextAreaElement>(MESSAGE_BOX_SELECTOR) ?? null
    );
}

/**
 * Puts the cursor in the chat panel's message box while `isRequested`, as
 * soon as the box is there (the chat may still be opening), then calls
 * `onFocused`. Returns the ref for the panel.
 */
export function useTaskAgentChatFocus(
    isRequested: boolean,
    onFocused: () => void,
): RefObject<HTMLElement | null> {
    const panelRef = useRef<HTMLElement>(null);

    useEffect(() => {
        if (!isRequested) {
            return;
        }

        const messageBox = findChatMessageBox(panelRef.current);

        if (messageBox) {
            messageBox.focus();
            onFocused();
        }
    });

    return panelRef;
}
