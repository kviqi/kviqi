export interface IEmojiOption {
    emoji: string;
    /** The emoji's name, for screen readers and for typing to jump to it. */
    label: string;
}

export interface IEmojiCategory {
    name: string;
    emoji: IEmojiOption[];
}

/** A curated set of emoji to react with, grouped like a chat app's picker. */
export const EMOJI_CATEGORIES: IEmojiCategory[] = [
    {
        name: 'Smileys',
        emoji: [
            { emoji: '😀', label: 'Grinning face' },
            { emoji: '😄', label: 'Smiling face with open mouth' },
            { emoji: '😂', label: 'Face with tears of joy' },
            { emoji: '🙂', label: 'Slightly smiling face' },
            { emoji: '😉', label: 'Winking face' },
            { emoji: '😍', label: 'Heart eyes' },
            { emoji: '🥰', label: 'Smiling face with hearts' },
            { emoji: '😎', label: 'Sunglasses' },
            { emoji: '🤔', label: 'Thinking face' },
            { emoji: '🙃', label: 'Upside-down face' },
            { emoji: '😅', label: 'Grinning face with sweat' },
            { emoji: '😬', label: 'Grimacing face' },
            { emoji: '😮', label: 'Face with open mouth' },
            { emoji: '😢', label: 'Crying face' },
            { emoji: '😭', label: 'Loudly crying face' },
            { emoji: '😡', label: 'Angry face' },
            { emoji: '🥳', label: 'Partying face' },
            { emoji: '😴', label: 'Sleeping face' },
            { emoji: '🤯', label: 'Exploding head' },
            { emoji: '🫠', label: 'Melting face' },
        ],
    },
    {
        name: 'Hands',
        emoji: [
            { emoji: '👍', label: 'Thumbs up' },
            { emoji: '👎', label: 'Thumbs down' },
            { emoji: '👏', label: 'Clapping hands' },
            { emoji: '🙌', label: 'Raising hands' },
            { emoji: '🙏', label: 'Folded hands' },
            { emoji: '👋', label: 'Waving hand' },
            { emoji: '✌️', label: 'Victory hand' },
            { emoji: '🤞', label: 'Crossed fingers' },
            { emoji: '👌', label: 'OK hand' },
            { emoji: '🤝', label: 'Handshake' },
            { emoji: '💪', label: 'Flexed biceps' },
            { emoji: '👀', label: 'Eyes' },
        ],
    },
    {
        name: 'Hearts',
        emoji: [
            { emoji: '❤️', label: 'Red heart' },
            { emoji: '🧡', label: 'Orange heart' },
            { emoji: '💛', label: 'Yellow heart' },
            { emoji: '💚', label: 'Green heart' },
            { emoji: '💙', label: 'Blue heart' },
            { emoji: '💜', label: 'Purple heart' },
            { emoji: '🖤', label: 'Black heart' },
            { emoji: '💔', label: 'Broken heart' },
        ],
    },
    {
        name: 'Celebration',
        emoji: [
            { emoji: '🎉', label: 'Party popper' },
            { emoji: '🎊', label: 'Confetti ball' },
            { emoji: '🏆', label: 'Trophy' },
            { emoji: '🥇', label: 'Gold medal' },
            { emoji: '⭐', label: 'Star' },
            { emoji: '✨', label: 'Sparkles' },
            { emoji: '🔥', label: 'Fire' },
            { emoji: '🚀', label: 'Rocket' },
            { emoji: '💯', label: 'Hundred points' },
            { emoji: '🎯', label: 'Bullseye' },
        ],
    },
    {
        name: 'Work',
        emoji: [
            { emoji: '✅', label: 'Check mark' },
            { emoji: '☑️', label: 'Check box with check' },
            { emoji: '❌', label: 'Cross mark' },
            { emoji: '⚠️', label: 'Warning' },
            { emoji: '❓', label: 'Question mark' },
            { emoji: '❗', label: 'Exclamation mark' },
            { emoji: '📌', label: 'Pushpin' },
            { emoji: '📝', label: 'Memo' },
            { emoji: '📅', label: 'Calendar' },
            { emoji: '⏰', label: 'Alarm clock' },
            { emoji: '💡', label: 'Light bulb' },
            { emoji: '🐛', label: 'Bug' },
            { emoji: '🔧', label: 'Wrench' },
            { emoji: '📈', label: 'Chart increasing' },
            { emoji: '🧠', label: 'Brain' },
            { emoji: '🤖', label: 'Robot' },
        ],
    },
    {
        name: 'Nature and food',
        emoji: [
            { emoji: '☀️', label: 'Sun' },
            { emoji: '🌈', label: 'Rainbow' },
            { emoji: '🌱', label: 'Seedling' },
            { emoji: '🍀', label: 'Four leaf clover' },
            { emoji: '🐢', label: 'Turtle' },
            { emoji: '🦄', label: 'Unicorn' },
            { emoji: '☕', label: 'Hot beverage' },
            { emoji: '🍕', label: 'Pizza' },
            { emoji: '🍰', label: 'Shortcake' },
            { emoji: '🍻', label: 'Clinking beer mugs' },
        ],
    },
];

const LABELS_BY_EMOJI = new Map(
    EMOJI_CATEGORIES.flatMap((category) =>
        category.emoji.map((option) => [option.emoji, option.label] as const),
    ),
);

/** The emoji's name, or the emoji itself when it is not in the catalog. */
export function emojiLabel(emoji: string): string {
    return LABELS_BY_EMOJI.get(emoji) ?? emoji;
}
