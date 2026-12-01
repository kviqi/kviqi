import type { TConversationMessageData } from '@/lib/conversation-helpers';
import { joinWords } from '@/lib/join-words';

export type TReactionData =
    App.Actions.Conversation.Data.ConversationMessageReactionData;

/** Adds the viewer's reaction to one pill, or takes it away. */
function toggleViewerReaction(
    reactions: readonly TReactionData[],
    emoji: string,
    viewerName: string,
): TReactionData[] {
    const existing = reactions.find((reaction) => reaction.emoji === emoji);

    if (existing === undefined) {
        return [
            ...reactions,
            { emoji, count: 1, reacted_by_viewer: true, names: [viewerName] },
        ];
    }

    if (existing.reacted_by_viewer) {
        const nameIndex = existing.names.indexOf(viewerName);

        return reactions
            .map((reaction) =>
                reaction === existing
                    ? {
                          ...reaction,
                          count: reaction.count - 1,
                          reacted_by_viewer: false,
                          names: reaction.names.filter(
                              (_, index) => index !== nameIndex,
                          ),
                      }
                    : reaction,
            )
            .filter((reaction) => reaction.count > 0);
    }

    return reactions.map((reaction) =>
        reaction === existing
            ? {
                  ...reaction,
                  count: reaction.count + 1,
                  reacted_by_viewer: true,
                  names: [...reaction.names, viewerName],
              }
            : reaction,
    );
}

/**
 * The messages with the viewer's reaction toggled on one of them, for an
 * optimistic update before the server answers.
 */
export function toggleReactionIn(
    messages: readonly TConversationMessageData[],
    messagePublicId: string,
    emoji: string,
    viewerName: string,
): TConversationMessageData[] {
    return messages.map((message) =>
        message.public_id === messagePublicId
            ? {
                  ...message,
                  reactions: toggleViewerReaction(
                      message.reactions,
                      emoji,
                      viewerName,
                  ),
              }
            : message,
    );
}

/**
 * Who reacted, with you first: "You and Anna reacted", "Anna, Jonas and 2
 * others reacted".
 */
export function reactionSummary(
    reaction: TReactionData,
    viewerName: string,
): string {
    const others = [...reaction.names];

    if (reaction.reacted_by_viewer) {
        const viewerIndex = others.indexOf(viewerName);

        if (viewerIndex !== -1) {
            others.splice(viewerIndex, 1);
        }
    }

    const shown = reaction.reacted_by_viewer ? ['You', ...others] : others;
    const unnamed = reaction.count - shown.length;

    if (unnamed > 0) {
        shown.push(unnamed === 1 ? '1 other' : `${unnamed} others`);
    }

    return `${joinWords(shown)} reacted`;
}
