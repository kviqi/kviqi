import { useEffect } from 'react';
import { BrowseChannelsDialog } from '@/components/inbox/browse-channels-dialog';
import { ChannelDialog } from '@/components/inbox/channel-dialog';
import { NewChatDialog } from '@/components/inbox/new-chat-dialog';
import { NewDirectMessageDialog } from '@/components/inbox/new-direct-message-dialog';
import { useLazyPageProp } from '@/hooks/use-lazy-page-prop';
import type { TAgentData } from '@/lib/agent-kinds';
import type {
    TBrowseChannelData,
    TStackUserData,
} from '@/lib/conversation-helpers';

/** The dialogs Messages opens from its "New" menu and its groups' "+". */
export type TMessagesDialog = 'direct' | 'chat' | 'channel' | 'browse';

export interface IMessagesDialogsProps {
    dialog: TMessagesDialog | null;
    onOpen(dialog: TMessagesDialog): void;
    onClose(): void;
}

/**
 * New message, New chat, New channel and Browse channels, one at a time.
 * Opening one loads its list: the people in the stack for a message, your
 * agents for a chat, and the latest public channels to browse.
 */
export function MessagesDialogs({
    dialog,
    onOpen,
    onClose,
}: IMessagesDialogsProps) {
    const { value: agents, load: loadAgents } =
        useLazyPageProp<TAgentData[]>('agents');
    const { value: people, load: loadPeople } =
        useLazyPageProp<TStackUserData[]>('people');
    const { value: channels, load: loadChannels } =
        useLazyPageProp<TBrowseChannelData[]>('browse_channels');

    useEffect(() => {
        if (dialog === 'chat') {
            loadAgents();
        } else if (dialog === 'direct') {
            loadPeople();
            loadAgents();
        } else if (dialog === 'browse') {
            loadChannels({ fresh: true });
        }
    }, [dialog, loadAgents, loadPeople, loadChannels]);

    const closeWhenHidden = (open: boolean): void => {
        if (!open) {
            onClose();
        }
    };

    return (
        <>
            <NewDirectMessageDialog
                open={dialog === 'direct'}
                onOpenChange={closeWhenHidden}
                people={people}
                agents={agents}
            />
            <NewChatDialog
                open={dialog === 'chat'}
                onOpenChange={closeWhenHidden}
                agents={agents}
            />
            <ChannelDialog
                open={dialog === 'channel'}
                onOpenChange={closeWhenHidden}
            />
            <BrowseChannelsDialog
                open={dialog === 'browse'}
                onOpenChange={closeWhenHidden}
                channels={channels}
                onNewChannel={() => onOpen('channel')}
            />
        </>
    );
}
