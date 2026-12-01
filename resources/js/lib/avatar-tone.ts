/** Solid colors for initials, with white text. */
const INITIALS_TONES = [
    'bg-avatar-1',
    'bg-avatar-2',
    'bg-avatar-3',
    'bg-avatar-4',
    'bg-avatar-5',
] as const;

/** Soft tiles behind emoji pictures. */
const EMOJI_TILES = [
    'bg-avatar-tile-1',
    'bg-avatar-tile-2',
    'bg-avatar-tile-3',
    'bg-avatar-tile-4',
] as const;

function hashOf(value: string): number {
    let hash = 0;

    for (const character of value) {
        hash = (hash * 31 + (character.codePointAt(0) ?? 0)) >>> 0;
    }

    return hash;
}

/** The same color for the same name, every time. */
export function initialsToneClass(name: string): string {
    return INITIALS_TONES[hashOf(name) % INITIALS_TONES.length];
}

/** The same soft tile for the same emoji, every time. */
export function emojiTileClass(emoji: string): string {
    return EMOJI_TILES[hashOf(emoji) % EMOJI_TILES.length];
}
