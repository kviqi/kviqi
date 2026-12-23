import { createContext, useContext } from 'react';

/** What every message in the list shares, read once for the whole list. */
export interface IMessageListContext {
    /** Your six quick reactions, most used first. */
    quickReactions: string[];
    viewerName: string;
    /** Where the messages appear, such as the chat's title, for quotes. */
    conversationLabel: string;
    /** In a chat or channel, agents' messages say whose agent wrote them. */
    isGroup: boolean;
    /** The simpler look for a narrow panel, such as beside the task list. */
    isCompact: boolean;
}

export const MessageListContext = createContext<IMessageListContext | null>(
    null,
);

/** What the messages of the list this component sits in share. */
export function useMessageListContext(): IMessageListContext {
    const context = useContext(MessageListContext);

    if (context === null) {
        throw new Error(
            'useMessageListContext must be used inside ConversationMessageList',
        );
    }

    return context;
}
