export type TConversationData = App.Actions.Conversation.Data.ConversationData;
export type TConversationMessageData =
    App.Actions.Conversation.Data.ConversationMessageData;
export type TAgentApprovalData =
    App.Actions.AgentApproval.Data.AgentApprovalData;
export type TParticipantData =
    App.Actions.Conversation.Data.ConversationParticipantData;
export type TConversationTaskData = App.Actions.Task.Data.TaskSummaryData;
export type TStackUserData = App.Actions.Stack.Data.StackUserData;
export type TBrowseChannelData =
    App.Actions.Conversation.Data.BrowseChannelData;
export type TChannelToolData = App.Actions.Conversation.Data.ChannelToolData;
export type TConnectedChannelToolData =
    App.Actions.Conversation.Data.ConnectedChannelToolData;
export type TConversationVisibility = App.Enums.ConversationVisibility;

/** The longest chat title, as `RenameChatData::MAX_TITLE_LENGTH` allows. */
export const CHAT_TITLE_MAX_LENGTH = 120;

/** The longest channel name, as `CreateChannelData::MAX_NAME_LENGTH` allows. */
export const CHANNEL_NAME_MAX_LENGTH = 80;

/** The longest channel description, as `CreateChannelData` allows. */
export const CHANNEL_DESCRIPTION_MAX_LENGTH = 250;

/** The longest tool name, as `ConnectChannelToolData::MAX_NAME_LENGTH` allows. */
export const TOOL_NAME_MAX_LENGTH = 80;

/** Messages from the same author this close together share one header. */
const MESSAGE_GROUP_WINDOW_MS = 5 * 60 * 1000;

/**
 * True when the message asks for a decision you have not made yet.
 */
export function isPendingApproval(
    message: TConversationMessageData | null,
): boolean {
    return (
        message?.kind === 'approval' && message.approval?.status === 'pending'
    );
}

/**
 * True for a chat or a channel, where people can be added and agents join;
 * false for a direct conversation.
 */
export function isGroupConversation(conversation: TConversationData): boolean {
    return conversation.kind !== 'direct';
}

/** "chat", "channel" or "conversation", for labels such as "Leave chat". */
export function conversationNoun(conversation: TConversationData): string {
    return conversation.kind === 'direct' ? 'conversation' : conversation.kind;
}

/**
 * The name a conversation goes by: a chat's title, a channel's name (without
 * its `#`), the other participants, or a fallback.
 */
export function conversationTitle(conversation: TConversationData): string {
    if (conversation.kind !== 'direct' && conversation.title) {
        return conversation.title;
    }

    if (conversation.participants.length === 0) {
        return 'Conversation';
    }

    return conversation.participants
        .map((participant) => participant.name)
        .join(', ');
}

/**
 * The agent taking part in a conversation, if any.
 */
export function conversationAgent(
    conversation: TConversationData,
): TParticipantData | null {
    return (
        conversation.participants.find((participant) => participant.is_agent) ??
        null
    );
}

/**
 * Splits the list into channels, chats and direct conversations, keeping the
 * server's newest-first order.
 */
export function groupConversations(conversations: TConversationData[]): {
    channels: TConversationData[];
    chats: TConversationData[];
    direct: TConversationData[];
} {
    return {
        channels: conversations.filter(
            (conversation) => conversation.kind === 'channel',
        ),
        chats: conversations.filter(
            (conversation) => conversation.kind === 'chat',
        ),
        direct: conversations.filter(
            (conversation) => conversation.kind === 'direct',
        ),
    };
}

/**
 * Whose agent a participant is, said in a few words: "your", "shared", or
 * "Anna's". Null for a person.
 */
export function participantOwnerLabel(
    participant: TParticipantData,
): string | null {
    if (!participant.is_agent) {
        return null;
    }

    if (participant.is_shared_agent) {
        return 'shared';
    }

    if (participant.is_viewers_agent) {
        return 'your';
    }

    return `${participant.owner_name ?? 'Someone'}'s`;
}

/**
 * What an agent in a chat or channel does: "Your agent · answers when you tag
 * it", or "Anna's agent · answers when Anna tags it". Where your messages
 * start your agents, it answers every message.
 */
export function groupAgentDescription(
    participant: TParticipantData,
    agentsStartOnTag: boolean,
): string {
    const owner = participant.owner_name ?? 'Someone';

    if (participant.is_shared_agent) {
        return agentsStartOnTag
            ? 'Shared agent · answers whoever tags it'
            : 'Shared agent · answers your messages';
    }

    if (participant.is_viewers_agent) {
        return agentsStartOnTag
            ? 'Your agent · answers when you tag it'
            : 'Your agent · answers your messages';
    }

    return agentsStartOnTag
        ? `${owner}'s agent · answers when ${owner} tags it`
        : `${owner}'s agent`;
}

/**
 * True when a message follows the previous one closely enough to share its
 * author and time header. Questions and approvals always get their own.
 */
export function continuesPreviousMessage(
    previous: TConversationMessageData | undefined,
    message: TConversationMessageData,
): boolean {
    if (!previous || message.kind !== 'message') {
        return false;
    }

    const gap =
        new Date(message.created_at).getTime() -
        new Date(previous.created_at).getTime();

    return (
        previous.author.email === message.author.email &&
        gap >= 0 &&
        gap < MESSAGE_GROUP_WINDOW_MS &&
        isSameDay(previous.created_at, message.created_at)
    );
}

export function isSameDay(first: string, second: string): boolean {
    return new Date(first).toDateString() === new Date(second).toDateString();
}

/**
 * "Today", "Yesterday", or the date, for the divider above a day's messages.
 */
export function messageDayLabel(iso: string): string {
    const date = new Date(iso);
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);

    if (date.toDateString() === today.toDateString()) {
        return 'Today';
    }

    if (date.toDateString() === yesterday.toDateString()) {
        return 'Yesterday';
    }

    return date.toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year:
            date.getFullYear() === today.getFullYear() ? undefined : 'numeric',
    });
}

/**
 * The title of the task an approval is about, also when you can no longer see
 * it. A `create_tasks` approval is about no single task.
 */
export function approvalTaskTitle(approval: TAgentApprovalData): string {
    return approval.task?.title || approval.task_title || 'Untitled task';
}

/**
 * The container a `create_tasks` approval adds its tasks to, or "a container"
 * when you cannot see it, so its name is never shown to you.
 */
export function approvalContainerName(approval: TAgentApprovalData): string {
    return approval.container?.name ?? 'a container';
}

/**
 * What a change to a conversation's members, agents or settings reloads, so
 * the details panel and the list catch up without a full visit.
 */
export const CONVERSATION_CHANGE_PROPS = ['conversation', 'conversations'];

/** A channel's name as it is written in text: `#errors`. */
export function channelHeading(name: string): string {
    return `#${name}`;
}

/** The heading for a chat or channel: `#errors`, or the chat's title. */
export function conversationHeading(conversation: TConversationData): string {
    const title = conversationTitle(conversation);

    return conversation.kind === 'channel' ? channelHeading(title) : title;
}

/**
 * What sending a reply does: in a channel, or a chat with other people or
 * several agents, tagging an agent starts it; alone with one agent, every
 * message does. Nothing when no agent is in it, or with `leavesOutObvious`
 * when you are alone with one.
 */
export function replyHint(
    conversation: TConversationData,
    leavesOutObvious = false,
): string {
    if (conversation.agents_start_on_tag) {
        return 'Tag an agent with @ to get an answer.';
    }

    if (conversation.replies_start_agent) {
        return leavesOutObvious ? '' : 'Your message starts the agent.';
    }

    return conversation.participants.some((participant) => participant.is_agent)
        ? "A reply here won't wake the agent."
        : '';
}
