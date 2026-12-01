import { useEffect } from 'react';
import { useLazyPageProp } from '@/hooks/use-lazy-page-prop';
import type {
    TChannelToolData,
    TConversationData,
} from '@/lib/conversation-helpers';

/**
 * A channel's connected tools, for its creator and stack admins: loaded when
 * its details open, and again after a visit drops them. Connecting and
 * revoking reload them. Undefined while loading, and null for anyone else or
 * anything but a channel.
 */
export function useChannelTools(
    conversation: TConversationData,
): TChannelToolData[] | null | undefined {
    const { value: tools, load } = useLazyPageProp<TChannelToolData[] | null>(
        'tools',
    );
    const canSeeTools =
        conversation.kind === 'channel' && conversation.can_manage;
    const needsTools = canSeeTools && tools === undefined;

    useEffect(() => {
        // `load` asks once while a request is under way, across components.
        if (needsTools) {
            load();
        }
    }, [needsTools, load]);

    return canSeeTools ? tools : null;
}
