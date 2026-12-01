import type { TParticipantData } from '@/lib/conversation-helpers';
import { conversationGroupMentions } from '@/lib/group-mentions';

/** Someone in a chat or channel to tag with `@`, or a group like `@everyone`. */
export interface IConversationMentionCandidate {
    email: string;
    name: string;
    avatar_emoji: string | null;
    is_agent: boolean;
    /** A group tag, such as `@everyone`, rather than one person. */
    is_group: boolean;
    /** "Your agent, will answer", or "Anna's agent, mention only". */
    note: string | null;
    /** Your own agent, which starts when you tag it. */
    willAnswer: boolean;
}

/**
 * The agents (yours first), the people, and then the group tags of a chat or
 * channel, as the `@` list shows them. Only a channel has `@channel`.
 */
export function conversationMentionCandidates(
    participants: TParticipantData[],
    isChannel: boolean,
): IConversationMentionCandidate[] {
    const candidates = participants.map((participant) => ({
        email: participant.email,
        name: participant.name,
        avatar_emoji: participant.avatar_emoji,
        is_agent: participant.is_agent,
        is_group: false,
        willAnswer: participant.is_viewers_agent || participant.is_shared_agent,
        note: participant.is_agent
            ? participant.is_shared_agent
                ? 'Shared agent, will answer'
                : participant.is_viewers_agent
                  ? 'Your agent, will answer'
                  : `${participant.owner_name ?? 'Someone'}'s agent, mention only`
            : null,
    }));
    const groups = conversationGroupMentions(isChannel).map((group) => ({
        email: group.email,
        name: group.name,
        avatar_emoji: null,
        is_agent: false,
        is_group: true,
        willAnswer: false,
        note: group.description,
    }));
    const rank = (candidate: IConversationMentionCandidate): number =>
        candidate.willAnswer ? 0 : candidate.is_agent ? 1 : 2;

    return [
        ...[...candidates].sort((first, second) => rank(first) - rank(second)),
        ...groups,
    ];
}
