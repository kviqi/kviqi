export type TReactionEmoji = App.Enums.ReactionEmoji;
export type TReactionSummaryData = App.Actions.Shared.Data.ReactionSummaryData;

/** The reactions a task comment or project note can have, in the order they show. */
export const REACTION_OPTIONS: Array<{
    emoji: TReactionEmoji;
    label: string;
    glyph: string;
}> = [
    { emoji: 'thumbs_up', label: 'Thumbs up', glyph: '👍' },
    { emoji: 'heart', label: 'Heart', glyph: '❤️' },
    { emoji: 'laugh', label: 'Laugh', glyph: '😂' },
];
