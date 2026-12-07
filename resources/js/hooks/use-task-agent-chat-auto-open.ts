import { router } from '@inertiajs/react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import type { IUseTaskAgentChatReturn } from '@/hooks/use-task-agent-chat';

/**
 * Opens the chat the panel is on by itself (`chatPublicId`, null when none
 * needs opening), replacing the history entry. It waits for a visit that
 * isn't a background one (such as "Show done" or a saved view) to finish
 * rather than interrupt it, and opens again once such a visit that
 * interrupted the opening is done. Each chat opens once, so a visit that
 * fails isn't retried.
 */
export function useTaskAgentChatAutoOpen(
    chatPublicId: string | null,
    openChat: IUseTaskAgentChatReturn['open'],
): void {
    const openedChatRef = useRef<string | null>(null);
    const waitingChatRef = useRef<string | null>(null);
    const isVisitInFlightRef = useRef(false);
    const [attempt, setAttempt] = useState(0);

    useEffect(() => {
        const stopOnStart = router.on('start', (event) => {
            if (!event.detail.visit.async) {
                isVisitInFlightRef.current = true;
            }
        });
        const stopOnFinish = router.on('finish', (event) => {
            const { visit } = event.detail;

            // One that was interrupted has another visit right behind it.
            if (visit.async || visit.interrupted) {
                return;
            }

            isVisitInFlightRef.current = false;

            if (waitingChatRef.current !== null) {
                setAttempt((count) => count + 1);
            }
        });

        return () => {
            stopOnStart();
            stopOnFinish();
        };
    }, []);

    const open = useEffectEvent((conversationPublicId: string) => {
        openedChatRef.current = conversationPublicId;
        openChat(conversationPublicId, {
            replace: true,
            onCancel: () => {
                if (openedChatRef.current === conversationPublicId) {
                    openedChatRef.current = null;
                    waitingChatRef.current = conversationPublicId;
                }
            },
        });
    });

    useEffect(() => {
        // Once a chat is open, going back to none opens the latest again.
        if (chatPublicId === null) {
            openedChatRef.current = null;
            waitingChatRef.current = null;

            return;
        }

        if (openedChatRef.current === chatPublicId) {
            return;
        }

        if (isVisitInFlightRef.current) {
            waitingChatRef.current = chatPublicId;

            return;
        }

        waitingChatRef.current = null;
        open(chatPublicId);
    }, [chatPublicId, attempt]);
}
