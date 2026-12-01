import { useEffect, useRef } from 'react';
import { toast } from 'sonner';
import { usePageQuery } from '@/hooks/use-page-query';

/**
 * The message a link points at (`?message={public_id}`). The first time the
 * conversation shows with it, this scrolls the message into view and focuses
 * it, or says it is too old when it is not among the messages shown. The
 * list then opens here instead of at the newest message.
 */
export function useMessageLinkTarget(
    conversationPublicId: string,
): string | null {
    const targetPublicId = usePageQuery().get('message');
    const handledRef = useRef<string | null>(null);

    useEffect(() => {
        const key = `${conversationPublicId}:${targetPublicId}`;

        if (targetPublicId === null || handledRef.current === key) {
            return;
        }

        handledRef.current = key;
        const element = document.getElementById(`message-${targetPublicId}`);

        if (element === null) {
            toast('That message is too old to show here');

            return;
        }

        element.scrollIntoView({ block: 'center' });
        element.focus({ preventScroll: true });
    }, [conversationPublicId, targetPublicId]);

    return targetPublicId;
}
